<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_Datepicker')) {
  /**
   * Manages the Trunkrs delivery date picker in the WooCommerce checkout.
   *
   * Native datepicker (default):
   *   Fetches available delivery dates from the Trunkrs API, shows them as
   *   selectable chips next to the Trunkrs shipping option, and stores the
   *   customer's choice so announceShipment() can forward it to the API.
   *
   * Merchant-provided datepicker:
   *   Disable the native picker in plugin settings and either:
   *   a) Let an existing delivery-date plugin (Tyche, YITH) set the date —
   *      the plugin already reads those meta keys automatically.
   *   b) Set the '_trunkrs_wc_delivery_date_ts' order meta (Unix timestamp) yourself.
   *   c) Use the `trunkrs_delivery_date` filter to return a Y-m-d string from
   *      any source at order-creation time.
   *
   * REST endpoint (public, no auth required):
   *   GET /wp-json/trunkrs/v1/timeslots?country=NL&orderValue=49.95
   *   Returns available delivery dates that can be used by custom pickers.
   */
  class TRUNKRS_WC_Datepicker
  {
    /** Meta key where the chosen delivery timestamp is stored on the order. */
    const DATE_META_KEY = '_trunkrs_wc_delivery_date_ts';

    /** Meta key where the chosen V2 timeslot ID is stored on the order. */
    const TIMESLOT_ID_META_KEY = '_trunkrs_wc_timeslot_id';

    /** Hidden POST field for the selected date (Y-m-d). */
    const POST_FIELD_KEY = 'trunkrs_delivery_date';

    /** Hidden POST field for the selected V2 timeslot ID. */
    const TIMESLOT_FIELD_KEY = 'trunkrs_timeslot_id';

    public function __construct()
    {
      add_action('rest_api_init', [$this, 'registerRoutes']);
      // After TRUNKRS_WC_AssetLoader (priority 10) registered the checkout script.
      add_action('wp_enqueue_scripts', [$this, 'enqueueAssets'], 20);

      // Classic checkout: save before the order hooks run (priority 5).
      add_action('woocommerce_checkout_order_processed', [$this, 'saveDeliveryDate'], 5);

      // Block checkout: register Store API extension and save handler.
      // The plugin loads on `init`, after WooCommerce fired woocommerce_blocks_loaded,
      // so a plain add_action would never run and the chosen date would be dropped.
      if (did_action('woocommerce_blocks_loaded')) {
        $this->registerStoreApiExtension();
      } else {
        add_action('woocommerce_blocks_loaded', [$this, 'registerStoreApiExtension']);
      }
    }

    // -------------------------------------------------------------------------
    // REST endpoint
    // -------------------------------------------------------------------------

    public function registerRoutes(): void
    {
      register_rest_route('trunkrs/v1', '/timeslots', [
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => [$this, 'handleTimeslotsRequest'],
        'permission_callback' => '__return_true',
        'args'                => [
          // Public endpoint: only accept known values, so arbitrary input cannot
          // create cache entries.
          'country' => [
            'default'           => 'NL',
            'type'              => 'string',
            'enum'              => TRUNKRS_WC_Api::TIMESLOT_COUNTRIES,
            'validate_callback' => 'rest_validate_request_arg',
          ],
          'all' => [
            'default'           => '0',
            'type'              => 'string',
            'enum'              => ['0', '1'],
          ],
        ],
      ]);
    }

    public function handleTimeslotsRequest(WP_REST_Request $request): WP_REST_Response
    {
      if (!TRUNKRS_WC_Settings::isConfigured()) {
        return new WP_REST_Response([], 200);
      }

      $timeslots = TRUNKRS_WC_Api::getTimeslots(
        $request->get_param('country')
      );

      // ?all=1 skips the time-expired filter (used by admin panel to read the API cutoff time).
      if ($request->get_param('all') === '1') {
        return new WP_REST_Response($timeslots, 200);
      }

      return new WP_REST_Response($this->filterTimeslots($timeslots), 200);
    }

    /**
     * Filters and adjusts the timeslots array based on merchant settings:
     *  1. Removes slots whose effective cut-off time has already passed.
     *  2. Removes slots further into the future than maxDaysAhead (when set).
     *  3. Replaces the displayed cut-off text with the merchant's override (when set).
     *
     * All time comparisons use Europe/Amsterdam as the reference zone.
     */
    private function filterTimeslots(array $timeslots): array
    {
      $amsterdam = new DateTimeZone('Europe/Amsterdam');
      $now       = new DateTime('now', $amsterdam);
      $today     = $now->format('Y-m-d');

      $maxDaysAhead   = TRUNKRS_WC_Settings::getMaxDaysAhead();
      $cutoffOverride = TRUNKRS_WC_Settings::getCutoffTimeOverride(); // 'HH:MM' or ''

      // Pre-parse the merchant override as a DateTime for today (if valid).
      $overrideCutoffDt = null;
      if (!empty($cutoffOverride) && preg_match('/^\d{2}:\d{2}$/', $cutoffOverride)) {
        $overrideCutoffDt = DateTime::createFromFormat(
          'Y-m-d H:i',
          $today . ' ' . $cutoffOverride,
          $amsterdam
        ) ?: null;
      }

      // Pre-compute the latest allowed date string when maxDaysAhead is active.
      $limitDate = $maxDaysAhead > 0
        ? (clone $now)->modify("+{$maxDaysAhead} days")->format('Y-m-d')
        : null;

      $result = [];
      foreach ($timeslots as $slot) {
        $slotDate = $slot['date']; // Y-m-d

        // 1. Max days ahead filter.
        if ($limitDate !== null && $slotDate > $limitDate) {
          continue;
        }

        // 2. Expired cut-off filter.
        if ($slotDate === $today && $overrideCutoffDt !== null) {
          // Merchant override applies to today.
          if ($now > $overrideCutoffDt) {
            continue;
          }
        } elseif (!empty($slot['cutOffTime'])) {
          // Use the API-provided cut-off (UTC ISO-8601 string).
          $apiCutoff = new DateTime($slot['cutOffTime']); // UTC
          if ($now > $apiCutoff) {
            continue;
          }
        }

        // 3. Overwrite the displayed cut-off text when the merchant has set an override.
        if (!empty($cutoffOverride)) {
          $slot['cutOffFormatted'] = $cutoffOverride;
        }

        $result[] = $slot;
      }

      return $result;
    }

    // -------------------------------------------------------------------------
    // Asset loading
    // -------------------------------------------------------------------------

    public function enqueueAssets(): void
    {
      if (!is_checkout()) return;
      if (!TRUNKRS_WC_Settings::isConfigured()) return;

      // Native picker can be disabled from settings or via filter.
      // Also auto-disable when a known third-party delivery date plugin is active,
      // to avoid showing two datepickers in the same checkout.
      $thirdPartyActive = class_exists('Order_Delivery_Date')         // Tyche
        || class_exists('YITH_YWCDD_Frontend')                        // YITH
        || class_exists('Iconic_WDS')                                  // Iconic WooCommerce Delivery Slots
        || defined('WOOCOMMERCE_APPOINTMENTS_VERSION');                // WooCommerce Appointments

      $nativeEnabled = TRUNKRS_WC_Settings::isNativeDatepickerEnabled()
        && !$thirdPartyActive
        && apply_filters('trunkrs_datepicker_enabled', true);

      // The script itself is enqueued once by TRUNKRS_WC_AssetLoader; only
      // attach the datepicker config to that handle here.
      $handle = TRUNKRS_WC_Bootstrapper::DOMAIN . '-checkout';
      if (!wp_script_is($handle, 'enqueued')) return;

      wp_localize_script($handle, 'trunkrsCheckout', [
        'timeslotsUrl'    => rest_url('trunkrs/v1/timeslots'),
        'nonce'           => wp_create_nonce('wp_rest'),
        'fieldKey'        => self::POST_FIELD_KEY,
        'timeslotFieldKey' => self::TIMESLOT_FIELD_KEY,
        'methodId'        => TRUNKRS_WC_Bootstrapper::DOMAIN,
        'nativeEnabled'   => $nativeEnabled,
        'logoUrl'         => TRUNKRS_WC_Settings::getUseDark()
          ? TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-light.svg')
          : TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-indigo.svg'),
        'locale'          => get_locale(),
      ]);
    }

    // -------------------------------------------------------------------------
    // Order save
    // -------------------------------------------------------------------------

    /**
     * Classic checkout: reads the date and timeslot ID from the submitted form.
     * Fires at priority 5 so the values are stored before announceShipment() runs.
     */
    public function saveDeliveryDate(string $orderId): void
    {
      $order = wc_get_order((int) $orderId);
      if (!$order) return;

      // Native picker fields.
      // WooCommerce verifies the checkout nonce before woocommerce_checkout_order_processed.
      // phpcs:disable WordPress.Security.NonceVerification.Missing
      $rawDate       = isset($_POST[self::POST_FIELD_KEY]) ? sanitize_text_field(wp_unslash($_POST[self::POST_FIELD_KEY])) : '';
      $rawTimeslotId = isset($_POST[self::TIMESLOT_FIELD_KEY]) ? absint(wp_unslash($_POST[self::TIMESLOT_FIELD_KEY])) : 0;
      // phpcs:enable WordPress.Security.NonceVerification.Missing

      // Allow merchant to override date via filter.
      $date = apply_filters('trunkrs_delivery_date', $rawDate ?: null, $order);

      $this->persistDate($order, $date, $rawTimeslotId ?: null);
    }

    // -------------------------------------------------------------------------
    // Block checkout — Store API extension
    // -------------------------------------------------------------------------

    /**
     * Registers the `trunkrs` namespace in the WooCommerce Store API checkout
     * schema and hooks the handler that reads submitted extension data.
     *
     * Runs on `woocommerce_blocks_loaded` so the Store API classes are available.
     */
    public function registerStoreApiExtension(): void
    {
      if (!function_exists('woocommerce_store_api_register_endpoint_data')) {
        return;
      }

      woocommerce_store_api_register_endpoint_data([
        'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema::IDENTIFIER,
        'namespace'       => 'trunkrs',
        'schema_callback' => function () {
          return [
            'timeslot_id'   => [
              'description' => 'Trunkrs V2 timeslot ID',
              'type'        => 'integer',
              'context'     => ['view', 'edit'],
              'readonly'    => false,
            ],
            'delivery_date' => [
              'description' => 'Trunkrs delivery date (Y-m-d)',
              'type'        => 'string',
              'context'     => ['view', 'edit'],
              'readonly'    => false,
            ],
          ];
        },
        'schema_type'     => ARRAY_A,
      ]);

      // Fires before order_processed; has access to the raw REST request.
      add_action(
        'woocommerce_store_api_checkout_update_order_from_request',
        [$this, 'saveDeliveryDateFromBlocksRequest'],
        5,
        2
      );
    }

    /**
     * Block checkout: reads timeslot ID and delivery date from the `trunkrs`
     * extension data submitted with the Store API checkout request.
     * Also applies the `trunkrs_delivery_date` filter as a fallback for
     * merchants using a custom date source.
     *
     * @param WC_Order        $order
     * @param WP_REST_Request $request
     */
    public function saveDeliveryDateFromBlocksRequest(WC_Order $order, WP_REST_Request $request): void
    {
      $extensions  = $request->get_param('extensions') ?? [];
      $trunkrsData = is_array($extensions['trunkrs'] ?? null) ? $extensions['trunkrs'] : [];

      $rawDate      = sanitize_text_field($trunkrsData['delivery_date'] ?? '');
      $rawTimeslotId = (int) ($trunkrsData['timeslot_id'] ?? 0);

      // Allow merchant to override or supply a date via filter.
      $date = apply_filters('trunkrs_delivery_date', $rawDate ?: null, $order);

      $this->persistDate($order, $date, $rawTimeslotId ?: null);
    }

    /**
     * Validates and stores the date (as Unix timestamp) and timeslot ID on the order.
     */
    private function persistDate(WC_Order $order, ?string $date, ?int $timeslotId): void
    {
      $saved = false;

      if (!empty($date)) {
        // '!' resets the time to midnight UTC, so the timestamp is the date itself (read back with gmdate()).
        $parsed = DateTime::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
        if ($parsed !== false) {
          TRUNKRS_WC_Utils::updateOrderMeta($order, self::DATE_META_KEY, $parsed->getTimestamp());
          $saved = true;
        }
      }

      if (!empty($timeslotId)) {
        TRUNKRS_WC_Utils::updateOrderMeta($order, self::TIMESLOT_ID_META_KEY, $timeslotId);
        $saved = true;
      }

      if ($saved) {
        $order->save();
      }
    }
  }
}

new TRUNKRS_WC_Datepicker();
