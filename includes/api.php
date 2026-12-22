<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_Api')) {
  if (!class_exists('WP_Http')) {
    include_once(ABSPATH . WPINC . '/class-http.php');
  }

  /**
   * Trunkrs integrations API client.
   *
   * All requests go to the portal integrations API (portalBaseUrl, e.g.
   * https://staging.shipping.trunkrs.app or https://shipping.trunkrs.app).
   * Auth: Authorization: Bearer <accessToken> (integration JWT) for all calls.
   */
  class TRUNKRS_WC_Api
  {
    /** Countries Trunkrs delivers to, and so the only ones timeslots are fetched for. */
    public const TIMESLOT_COUNTRIES = ['NL', 'BE'];

    /**
     * The only hosts the plugin ever talks to for the portal connection. The
     * connect form sends the portal URLs, so they are checked against this list
     * before being stored and again before every request; a store admin cannot
     * point the integration (and the data and tokens that travel with it) at a
     * server of their choice. Staging hosts are included for internal testing;
     * all are Trunkrs-operated.
     */
    public const ALLOWED_PORTAL_HOSTS = [
      'shipping.trunkrs.app',
      'api.portal.trunkrs.app',
      'portal.trunkrs.app',
      'staging.shipping.trunkrs.app',
      'staging.api.portal.trunkrs.app',
      'staging.portal.trunkrs.app',
    ];

    /**
     * Whether a URL points at an allowed Trunkrs portal host over https.
     */
    public static function isAllowedPortalUrl(string $url): bool
    {
      $host   = wp_parse_url($url, PHP_URL_HOST);
      $scheme = wp_parse_url($url, PHP_URL_SCHEME);

      return $scheme === 'https'
        && is_string($host)
        && in_array(strtolower($host), self::ALLOWED_PORTAL_HOSTS, true);
    }

    /**
     * Whether a URL is a safe place to fetch a label from: an allowed portal
     * host, or the AWS S3 storage the portal hands back as a signed URL. Used
     * together with wp_safe_remote_get() so a manipulated response cannot turn
     * the shop's web server into a fetcher for internal addresses (SSRF).
     */
    public static function isAllowedLabelUrl(string $url): bool
    {
      $host   = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
      $scheme = wp_parse_url($url, PHP_URL_SCHEME);

      if ($scheme !== 'https' || $host === '') {
        return false;
      }

      if (in_array($host, self::ALLOWED_PORTAL_HOSTS, true)) {
        return true;
      }

      // Signed object-storage GET URLs the portal hands back (AWS S3 presigned
      // links). This is a host allow-list for fetching a label the merchant
      // requested, not offloading plugin assets to a third party.
      // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- allow-list check, not asset offloading.
      return str_ends_with($host, '.amazonaws.com');
    }

    // -------------------------------------------------------------------------
    // HTTP transport
    // -------------------------------------------------------------------------

    /**
     * Makes an authenticated request to the portal integrations API.
     *
     * @param string      $method   HTTP method (GET, POST, PUT, PATCH, DELETE).
     * @param string      $path     Path relative to portalBaseUrl (e.g. '/v1/shipments').
     * @param array|null  $payload  Body (POST/PUT/PATCH) or query params (GET/DELETE).
     * @param int         $timeout  Timeout in milliseconds.
     */
    private static function makeRequest(string $method, string $path, ?array $payload = null, int $timeout = 10000)
    {
      $details     = TRUNKRS_WC_Settings::getIntegrationDetails();
      $portalBase  = is_array($details) ? rtrim($details['portalBaseUrl'] ?? '', '/') : '';
      $accessToken = TRUNKRS_WC_Settings::getAccessToken();

      // Reject a stored portal URL that is not an allowed Trunkrs host. This
      // also neutralises any value a store admin may have pointed elsewhere on
      // an older build before the connect form was locked down.
      if (empty($portalBase) || empty($accessToken) || !self::isAllowedPortalUrl($portalBase)) {
        return null;
      }

      $requestArgs = [
        'timeout'    => $timeout / 1000,
        'method'     => $method,
        'user-agent' => sprintf('Trunkrs/Woocommerce v%s', TRUNKRS_WC_VERSION),
        'headers'    => [
          'Authorization'        => 'Bearer ' . $accessToken,
          'Content-Type'         => 'application/json; charset=utf-8',
          'X-Integration-Source' => 'WooCommerce',
        ],
      ];

      $isPayloadMethod = in_array($method, ['POST', 'PUT', 'PATCH'], true);

      $url = $portalBase . '/' . ltrim($path, '/');

      if (!is_null($payload) && $isPayloadMethod) {
        $requestArgs['body'] = wp_json_encode($payload);
      } elseif (!is_null($payload)) {
        $qs   = http_build_query($payload);
        $url .= (strpos($url, '?') !== false ? '&' : '?') . $qs;
      }

      $httpRequest = new WP_Http();
      try {
        return $httpRequest->request($url, $requestArgs);
      } catch (Exception $exception) {
        return null;
      }
    }

    // -------------------------------------------------------------------------
    // Shipment announcement
    // -------------------------------------------------------------------------

    /**
     * Announces a shipment via the integrations API.
     *
     * @param WC_Order    $order        The WooCommerce order.
     * @param string      $reference    The order reference / key.
     * @param int|null    $timeSlotId   The V2 timeslot ID (from the datepicker).
     * @param string|null $serviceLevel SAME_DAY | SAME_DAY_FOOD | SAME_DAY_FROZEN_FOOD
     * @param array|null  $featureCodes Optional feature codes (requireAgeCheck, etc.)
     * @param string|null $thirdPartyDeliveryDate Date (Y-m-d) from a third-party datepicker (Tyche/YITH).
     * @return stdClass|null The first announced shipment object, or null on failure.
     */
    public static function announceShipment(
      WC_Order $order,
      string $reference,
      ?int $timeSlotId = null,
      ?string $serviceLevel = null,
      ?array $featureCodes = null,
      ?string $thirdPartyDeliveryDate = null
    ): ?stdClass {
      $companyName  = $order->get_shipping_company();
      $addressLine2 = $order->get_shipping_address_2();
      $address      = empty($addressLine2)
        ? $order->get_shipping_address_1()
        : $order->get_shipping_address_1() . ' ' . $addressLine2;

      $location = [
        'address'    => $address,
        'postalCode' => $order->get_shipping_postcode(),
        'city'       => $order->get_shipping_city(),
        'country'    => $order->get_shipping_country() ?: 'NL',
      ];

      $recipient = [
        'name'     => trim($order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name()),
        'email'    => $order->get_billing_email(),
        'location' => $location,
      ];

      if (!empty($companyName)) {
        $recipient['companyName'] = $companyName;
      }

      $phone = $order->get_billing_phone();
      if (!empty($phone) && preg_match('/^\+?[\d\s\-\(\)]{7,20}$/', trim($phone))) {
        $recipient['phoneNumber'] = $phone;
      }

      // Aggregate product weights. WooCommerce stores weight in the shop's
      // configured weight unit; convert to kg for the Trunkrs API.
      $totalWeightRaw = 0.0;
      $weightUnit     = get_option('woocommerce_weight_unit', 'kg');
      $contentsItems  = [];
      foreach ($order->get_items() as $item) {
        $contentsItems[] = ['name' => $item->get_name(), 'quantity' => $item->get_quantity()];

        $product = $item->get_product();
        if ($product && $product->has_weight()) {
          $totalWeightRaw += (float) $product->get_weight() * $item->get_quantity();
        }
      }

      // The portal requires a textual contents description for non-NL (BE)
      // recipients; send it for every shipment so the payload never 422s.
      $contentsDescription = TRUNKRS_WC_Utils::buildContentsDescription(
        $contentsItems,
        'Order ' . $order->get_order_number()
      );
      $contentsDescription = apply_filters('trunkrs_shipment_description', $contentsDescription, $order);

      $weightKg = match ($weightUnit) {
        'g'    => $totalWeightRaw / 1000,
        'lbs'  => $totalWeightRaw * 0.453592,
        'oz'   => $totalWeightRaw * 0.0283495,
        default => $totalWeightRaw,
      };

      $weightKg = $weightKg > 0 ? round($weightKg, 3) : 0.2;

      $shipment = [
        'reference' => $reference,
        'recipient' => $recipient,
        'service'   => $serviceLevel ?? TRUNKRS_WC_Settings::getDefaultServiceLevel(),
        'description' => [
          'description' => $contentsDescription,
          'weight'      => ['value' => $weightKg, 'unit' => 'kg'],
        ],
      ];

      // Customer order note → remark (delivery instructions).
      $customerNote = $order->get_customer_note();
      if (!empty($customerNote)) {
        $shipment['remark'] = $customerNote;
      }

      // A date the customer picked (our datepicker, then a third-party one)
      // beats the date of the slot behind the chosen shipping rate: shops that
      // show a single rate next to their own datepicker would otherwise have
      // every order announced for that rate's day.
      $deliveryDate = TRUNKRS_WC_Utils::pickDeliveryDate(
        self::getNativeDeliveryDate($order),
        $thirdPartyDeliveryDate,
        !empty($timeSlotId) ? self::getRateDeliveryDate($order) : null
      );
      // Today is left out on purpose: the portal then takes the earliest open
      // slot, which is today's. Sending today's date explicitly can be rejected
      // by the portal's date match (seen on staging), failing the announcement.
      $todayAmsterdam = wp_date('Y-m-d', null, new DateTimeZone('Europe/Amsterdam'));
      if ($deliveryDate && $deliveryDate !== $todayAmsterdam) {
        $shipment['intendedDeliveryDate'] = $deliveryDate;
      }

      if (!empty($featureCodes)) {
        $shipment['featureCodes'] = $featureCodes;
      }

      $body     = ['shipments' => [$shipment]];
      // 30s = API Gateway's own limit. A shorter client timeout can give up while the
      // portal still creates the shipment, so a retry would announce it twice.
      $response = self::makeRequest('POST', '/v1/shipments', $body, 30000);

      if (is_null($response) || is_wp_error($response)) {
        return null;
      }

      $code = (int) $response['response']['code'];
      if ($code < 200 || $code >= 300) {
        return null;
      }

      try {
        $decoded = json_decode($response['body']);
        // Integrations API response: { success: AnnouncedShipmentResult[], failed: string[], failedDesc: {} }
        $success = $decoded->success ?? [];
        if (!is_array($success) || empty($success)) {
          return null;
        }
        return $success[0];
      } catch (Exception $e) {
        return null;
      }
    }

    /**
     * Delivery date chosen in the native datepicker (or set by the merchant via
     * the `trunkrs_delivery_date` filter), stored as a UTC timestamp on the order.
     *
     * @param WC_Order $order
     * @return string|null Y-m-d or null when not set.
     */
    private static function getNativeDeliveryDate(WC_Order $order): ?string
    {
      $ts = (int) TRUNKRS_WC_Utils::getOrderMeta($order, '_trunkrs_wc_delivery_date_ts');
      // Stored as a UTC timestamp on the chosen date (see TRUNKRS_WC_Datepicker::persistDate()).
      return $ts > 0 ? gmdate('Y-m-d', $ts) : null;
    }

    /**
     * Delivery date of the slot behind the chosen shipping rate (multi-rate checkout).
     *
     * @param WC_Order $order
     * @return string|null Y-m-d or null if not available.
     */
    private static function getRateDeliveryDate(WC_Order $order): ?string
    {
      // Multi-rate checkout: delivery date stored as ISO string in shipping item meta.
      foreach ($order->get_items('shipping') as $item) {
        $date = $item->get_meta('deliveryDate');
        if (!empty($date)) {
          $parsed = date_create($date);
          if ($parsed) {
            return $parsed->format('Y-m-d');
          }
        }

        // The first announcement deletes deliveryDate from the shipping item, so
        // extra parcels and re-announcements fall back to the delivery window,
        // which stays. Without this the portal picks the next slot (often today).
        $windowOpen = $item->get_meta('deliveryWindowOpen');
        $windowTs   = !empty($windowOpen) ? strtotime($windowOpen) : false;
        if ($windowTs) {
          return wp_date('Y-m-d', $windowTs, new DateTimeZone('Europe/Amsterdam'));
        }
      }

      return null;
    }

    // -------------------------------------------------------------------------
    // Labels
    // -------------------------------------------------------------------------

    /**
     * Downloads the PDF label for a single shipment.
     *
     * The integrations API returns a signed S3 URL ({ url: string }) rather than
     * binary content. This method fetches the binary from that URL.
     *
     * @param string $trunkrsNr Trunkrs shipment number.
     * @return string|null Raw binary PDF, or null on failure.
     */
    public static function getLabel(string $trunkrsNr): ?string
    {
      $response = self::makeRequest('GET', '/v1/labels/' . $trunkrsNr, null, 15000);

      if (is_null($response) || is_wp_error($response) || (int) $response['response']['code'] !== 200) {
        return null;
      }

      try {
        $decoded = json_decode($response['body']);
        $signedUrl = $decoded->url ?? null;
        if (empty($signedUrl) || !self::isAllowedLabelUrl($signedUrl)) {
          return null;
        }
      } catch (Exception $e) {
        return null;
      }

      // Fetch the binary PDF from the signed S3 URL (no auth header needed).
      // wp_safe_remote_get() blocks internal/loopback addresses, so a tampered
      // response cannot make the server fetch an internal URL.
      $pdfResponse = wp_safe_remote_get($signedUrl, ['timeout' => 15]);

      if (is_wp_error($pdfResponse) || (int) wp_remote_retrieve_response_code($pdfResponse) !== 200) {
        return null;
      }

      return wp_remote_retrieve_body($pdfResponse);
    }

    /**
     * Downloads a combined PDF for one or more shipments (batch print).
     *
     * @param string[] $trunkrsNrs Array of Trunkrs shipment numbers.
     * @return string|null Raw binary PDF, or null on failure.
     */
    public static function getBatchLabels(array $trunkrsNrs): ?string
    {
      $response = self::makeRequest(
        'POST',
        '/v1/shipments/labels/pdf',
        ['trunkrsNumbers' => $trunkrsNrs],
        30000
      );

      if (is_null($response) || is_wp_error($response) || (int) $response['response']['code'] !== 200) {
        return null;
      }

      try {
        $decoded   = json_decode($response['body']);
        $signedUrl = $decoded->url ?? null;
        if (!empty($signedUrl)) {
          if (!self::isAllowedLabelUrl($signedUrl)) {
            return null;
          }
          // Fetch binary from signed URL. wp_safe_remote_get() blocks
          // internal/loopback addresses (SSRF guard).
          $pdfResponse = wp_safe_remote_get($signedUrl, ['timeout' => 30]);
          if (!is_wp_error($pdfResponse) && (int) wp_remote_retrieve_response_code($pdfResponse) === 200) {
            return wp_remote_retrieve_body($pdfResponse);
          }
          return null;
        }
      } catch (Exception $e) {
        // Fall through — response may already be binary.
      }

      // If the response is binary PDF directly (future-proofing).
      return $response['body'] ?? null;
    }

    // -------------------------------------------------------------------------
    // Cancellation
    // -------------------------------------------------------------------------

    /**
     * Cancels a shipment on the Trunkrs platform.
     *
     * @param string $trunkrsNr The Trunkrs shipment number.
     * @return bool Whether the cancellation succeeded.
     */
    public static function cancelShipment(string $trunkrsNr): bool
    {
      // A cancel is safe to repeat, so retry once when the API is briefly
      // unavailable (no response or a 5xx). Otherwise the WooCommerce order is
      // cancelled while the shipment stays live and still gets delivered.
      for ($attempt = 1; $attempt <= 2; $attempt++) {
        $response = self::makeRequest(
          'DELETE',
          '/v1/shipments/' . $trunkrsNr,
          null,
          10000
        );

        $isUnavailable = is_null($response)
          || is_wp_error($response)
          || (int) $response['response']['code'] >= 500;

        if (!$isUnavailable || $attempt === 2) {
          break;
        }
        sleep(2);
      }

      return !$isUnavailable
        && (int) $response['response']['code'] < 300;
    }

    // -------------------------------------------------------------------------
    // Serviceable area
    // -------------------------------------------------------------------------

    /**
     * Checks whether Trunkrs delivers to a given country + postal code.
     *
     * Returns true (fail-open) on request errors or 5xx responses.
     * Only a confirmed 200 (serviceable) or 404 (not in zone) affects the result.
     *
     * @param string $country    ISO 3166-1 alpha-2 (e.g. 'NL').
     * @param string $postalCode The customer's postal code.
     * @return bool True if the address is serviceable.
     */
    public static function isServiceableArea(string $country, string $postalCode): bool
    {
      $postalCode = TRUNKRS_WC_Utils::normalizePostalCode($postalCode);
      $cacheKey = 'trunkrs_wc_serviceable_area_' . md5($country . '_' . $postalCode);
      $cached   = get_transient($cacheKey);

      if ($cached !== false) {
        return (bool) $cached;
      }

      $response = self::makeRequest(
        'GET',
        '/serviceable-areas',
        ['country' => $country, 'postalCode' => $postalCode],
        5000
      );

      if (is_null($response) || is_wp_error($response)) {
        return true;
      }

      $httpCode = (int) $response['response']['code'];

      // Only a 404 means "not serviceable". Anything else unexpected (auth,
      // validation, server errors) fails open and does not block the merchant.
      if ($httpCode !== 200 && $httpCode !== 404) {
        return true;
      }

      $result = $httpCode === 200;

      set_transient($cacheKey, $result ? 1 : 0, 30 * MINUTE_IN_SECONDS);

      return $result;
    }

    // -------------------------------------------------------------------------
    // Timeslots
    // -------------------------------------------------------------------------

    /**
     * Retrieves available delivery timeslots for the given country.
     *
     * Returns an array of timeslot arrays with keys:
     *   id, date, deliveryWindowStart, deliveryWindowEnd, cutOffTime, cutOffFormatted
     *
     * @param string $country ISO 3166-1 alpha-2 country code (e.g. 'NL').
     * @return array
     */
    public static function getTimeslots(string $country = 'NL'): array
    {
      $country = strtoupper($country);
      if (!in_array($country, self::TIMESLOT_COUNTRIES, true)) {
        return [];
      }

      $cacheKey = 'trunkrs_wc_timeslots_' . strtolower($country);
      $cached   = get_transient($cacheKey);

      if ($cached !== false) {
        return $cached;
      }

      $response = self::makeRequest(
        'GET',
        '/timeslots',
        ['country' => $country],
        10000
      );

      if (is_null($response) || is_wp_error($response) || (int) $response['response']['code'] !== 200) {
        return [];
      }

      try {
        $decoded = json_decode($response['body']);
        if (!is_array($decoded)) {
          return [];
        }
      } catch (Exception $e) {
        return [];
      }

      $result = array_map(function ($slot) {
        // Integrations API returns: { id, date, deliveryWindowOpen, deliveryWindowClose, announceBefore }
        $deliveryOpen  = TRUNKRS_WC_Utils::parse8601($slot->deliveryWindowOpen ?? '');
        $deliveryClose = TRUNKRS_WC_Utils::parse8601($slot->deliveryWindowClose ?? '');
        $cutOff        = TRUNKRS_WC_Utils::parse8601($slot->announceBefore ?? '');
        $date          = TRUNKRS_WC_Utils::parse8601Date($slot->date ?? '');

        return [
          'id'                  => (int) $slot->id,
          'date'                => $date ? $date->format('Y-m-d') : ($deliveryOpen ? $deliveryOpen->format('Y-m-d') : ''),
          'deliveryWindowStart' => $slot->deliveryWindowOpen ?? '',
          'deliveryWindowEnd'   => $slot->deliveryWindowClose ?? '',
          'cutOffTime'          => $slot->announceBefore ?? '',
          // wp_date: date_i18n() treats its argument as an offset timestamp and would print UTC.
          'cutOffFormatted'     => $cutOff ? wp_date('H:i', $cutOff->getTimestamp(), new DateTimeZone('Europe/Amsterdam')) : '',
        ];
      }, $decoded);

      // Cache for 10 minutes — timeslots change as cut-off times pass.
      set_transient($cacheKey, $result, 10 * MINUTE_IN_SECONDS);

      return $result;
    }

    // -------------------------------------------------------------------------
    // Shipping rates
    // -------------------------------------------------------------------------

    /**
     * Fetches shipping rates from the portal.
     *
     * Returns an array with two keys:
     * - 'integration' — portal integration metadata (id, state, isStockTracked, customCheckoutDisplayText), or null on error
     * - 'rates'       — array of rate objects (price, timeslotId, deliveryDate, windows, announceBefore)
     *
     * @param string $country       ISO country code (e.g. 'NL', 'BE').
     * @param float  $orderValue    Product value in euros including VAT (see TRUNKRS_WC_Utils::cartContentsValue).
     * @param string $postalCode    Optional postal code for service-area filtering.
     * @return array{integration: ?array, rates: array}
     */
    public static function getShippingRates(string $country, float $orderValue, string $postalCode = ''): array
    {
      $empty = ['integration' => null, 'rates' => []];

      // Two decimals, with a dot: stable in the query string and the cache key.
      $orderValue = number_format(max(0, $orderValue), 2, '.', '');

      $postalCode = TRUNKRS_WC_Utils::normalizePostalCode($postalCode);
      $params = ['country' => $country, 'orderValue' => $orderValue];
      if (!empty($postalCode)) {
        $params['postalCode'] = $postalCode;
      }

      $cacheKey = 'trunkrs_wc_shipping_rates_' . md5($country . '_' . $orderValue . '_' . $postalCode);
      $cached   = get_transient($cacheKey);
      if ($cached !== false) {
        return $cached;
      }

      // shipping-rates lives on the portal (IntegrationAuthorizer, Bearer JWT).
      $details       = TRUNKRS_WC_Settings::getIntegrationDetails();
      $portalBaseUrl = is_array($details) ? ($details['portalBaseUrl'] ?? '') : '';
      $accessToken   = TRUNKRS_WC_Settings::getAccessToken();

      if (empty($portalBaseUrl) || empty($accessToken) || !self::isAllowedPortalUrl($portalBaseUrl)) {
        return $empty;
      }

      $qs   = http_build_query($params);
      $url  = rtrim($portalBaseUrl, '/') . '/v2/shipping-rates?' . $qs;
      $http = new WP_Http();
      try {
        $response = $http->request($url, [
          'method'  => 'GET',
          'timeout' => 8,
          'headers' => [
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type'  => 'application/json; charset=utf-8',
          ],
        ]);
      } catch (Exception $e) {
        return $empty;
      }

      $httpCode = is_null($response) || is_wp_error($response) ? 0 : (int) $response['response']['code'];
      if ($httpCode !== 200) {
        return $empty;
      }

      try {
        $decoded = json_decode($response['body'], true);
        if (!is_array($decoded)) {
          return $empty;
        }
      } catch (Exception $e) {
        return $empty;
      }

      // v2 response: { integration: { id, state, isStockTracked, customCheckoutDisplayText }, rates: [...] }
      $integrationMeta = $decoded['integration'] ?? null;
      $rawRates        = $decoded['rates'] ?? [];

      if (!is_array($rawRates)) {
        $rawRates = [];
      }

      $rates = array_map(function ($rate) {
        $deliveryDate = TRUNKRS_WC_Utils::parse8601($rate['deliveryDate'] ?? '');
        return [
          'price'               => (float) ($rate['price'] ?? 0),
          'timeslotId'          => (int) ($rate['timeslotId'] ?? 0),
          'deliveryDate'        => $deliveryDate ? $deliveryDate->format('Y-m-d') : '',
          'deliveryWindowOpen'  => $rate['deliveryWindowOpen'] ?? '',
          'deliveryWindowClose' => $rate['deliveryWindowClose'] ?? '',
          'announceBefore'      => $rate['announceBefore'] ?? '',
        ];
      }, $rawRates);

      $result = ['integration' => $integrationMeta, 'rates' => $rates];

      // Cache for 5 minutes — rates change as cut-off windows pass.
      set_transient($cacheKey, $result, 5 * MINUTE_IN_SECONDS);

      return $result;
    }

    // -------------------------------------------------------------------------
    // Webhooks
    // -------------------------------------------------------------------------

    /**
     * Lists all registered webhooks for this integration.
     * Returns an array of webhook objects: [{ id, url, event, header }]
     * Returns empty array on failure.
     */
    public static function listWebhooks(): array
    {
      $response = self::makeRequest('GET', '/v1/webhooks', null, 10000);

      if (is_null($response) || is_wp_error($response) || (int) $response['response']['code'] !== 200) {
        return [];
      }

      $decoded = json_decode($response['body']);
      // Portal returns a plain JSON array; microservices wrap in { data: [...] }.
      if (is_array($decoded)) {
        return $decoded;
      }
      return $decoded->data ?? [];
    }

    /**
     * Registers a webhook and returns a diagnostic array:
     *   ['id' => int|null, 'error' => string|null, 'body' => string]
     *
     * @param string $callbackUrl The URL Trunkrs should POST events to.
     * @param string $secret      The token sent in the X-API-Token header.
     * @param string $event       V2 event name: onStateUpdate | onCancellation | onCreation
     * @return array{id:int|null,error:string|null,body:string,code:int} `code` is
     *         the HTTP status (0 on transport failure); 422 means the portal
     *         already had a webhook for this event and did NOT replace its token,
     *         so a caller rotating the secret must delete and recreate it.
     */
    public static function registerWebhookRaw(string $callbackUrl, string $secret, string $event): array
    {
      $response = self::makeRequest(
        'POST',
        '/v1/webhooks',
        [
          'url'    => $callbackUrl,
          'header' => [
            'key'   => 'X-API-Token',
            'token' => $secret,
          ],
          'event'  => $event,
        ],
        10000
      );

      if (is_null($response)) {
        return ['id' => null, 'error' => 'HTTP request failed (null response)', 'body' => '', 'code' => 0];
      }

      if (is_wp_error($response)) {
        return ['id' => null, 'error' => $response->get_error_message(), 'body' => '', 'code' => 0];
      }

      $code = (int) $response['response']['code'];
      $body = $response['body'] ?? '';

      // 422 "already exist" — the portal already has a webhook for this event and
      // did NOT replace its token. Recover the real ID so the caller can delete
      // and recreate it; a rotating caller must not treat this as success.
      if ($code === 422) {
        $decoded = json_decode($body);
        $reason  = $decoded->reason ?? '';
        if (stripos($reason, 'already exist') !== false) {
          $existing = self::listWebhooks();
          $id = null;
          foreach ($existing as $wh) {
            if (($wh->event ?? '') === $event) {
              $id = $wh->id ?? null;
              break;
            }
          }
          return ['id' => $id, 'error' => null, 'body' => $body, 'code' => 422];
        }
      }

      if ($code < 200 || $code > 201) {
        return ['id' => null, 'error' => "HTTP $code", 'body' => $body, 'code' => $code];
      }

      $decoded = json_decode($body);
      $id      = $decoded->data->id ?? $decoded->id ?? null;

      return ['id' => $id, 'error' => null, 'body' => $body, 'code' => $code];
    }

    /**
     * Re-registers the given events onto $newSecret so the portal signs its
     * inbound calls with it. The portal's register endpoint updates an existing
     * event's token in place, so this both creates missing webhooks and rotates
     * existing ones. Returns the new event => id map on full success.
     *
     * If any event cannot be registered, the events already moved to $newSecret
     * are rolled back to $oldSecret and null is returned, so the portal and the
     * caller's stored secret never end up on different secrets (which would make
     * the receiver silently reject every inbound webhook). The caller must NOT
     * adopt $newSecret when this returns null.
     *
     * A 422 ("already exists") means the backend refused to replace the token;
     * it is treated as a failure to rotate (it never happens on the portal,
     * which updates in place) rather than silently left on the old secret.
     *
     * @param string[] $events
     * @return array<string,int>|null
     */
    public static function reRegisterWebhooks(string $callbackUrl, string $newSecret, string $oldSecret, array $events): ?array
    {
      $ids     = [];
      $changed = [];

      foreach ($events as $event) {
        $result = self::registerWebhookRaw($callbackUrl, $newSecret, (string) $event);
        $ok = $result['error'] === null
          && ($result['code'] ?? 0) !== 422
          && !empty($result['id']);

        if (!$ok) {
          // Undo the events we already moved, so the portal never ends up holding
          // a secret the caller will not store. With a previous secret, restore
          // it; without one (a fresh connect), the events were newly created, so
          // delete them rather than leave orphans the shop cannot validate.
          foreach ($changed as $doneEvent) {
            if ($oldSecret !== '') {
              self::registerWebhookRaw($callbackUrl, $oldSecret, (string) $doneEvent);
            } elseif (!empty($ids[(string) $doneEvent])) {
              self::removeWebhook((int) $ids[(string) $doneEvent]);
            }
          }
          return null;
        }

        $ids[(string) $event] = $result['id'];
        $changed[]            = $event;
      }

      return $ids;
    }

    /**
     * Registers a webhook for a specific event type.
     *
     * @param string $callbackUrl The URL Trunkrs should POST events to.
     * @param string $secret      The token sent in the X-API-Token header.
     * @param string $event       V2 event name: onStateUpdate | onCancellation | onCreation
     * @return stdClass|null The created webhook object (includes id), or null on failure.
     */
    public static function registerWebhook(string $callbackUrl, string $secret, string $event): ?stdClass
    {
      $result = self::registerWebhookRaw($callbackUrl, $secret, $event);
      if ($result['error'] !== null) {
        return null;
      }
      return json_decode($result['body'])->data ?? json_decode($result['body']);
    }

    /**
     * Updates the recipient address for an existing shipment.
     *
     * @param string   $trunkrsNr The Trunkrs shipment number.
     * @param WC_Order $order     The updated WooCommerce order.
     * @return bool Whether the update succeeded.
     */
    public static function updateRecipient(string $trunkrsNr, WC_Order $order): bool
    {
      // The portal expects { postalCode, houseNumber, country, streetName?, city? }.
      $parts = TRUNKRS_WC_Utils::splitStreetAndHouseNumber(
        $order->get_shipping_address_1(),
        $order->get_shipping_address_2()
      );
      if (is_null($parts)) {
        return false;
      }

      $body = [
        'postalCode'  => TRUNKRS_WC_Utils::normalizePostalCode($order->get_shipping_postcode()),
        'houseNumber' => $parts['houseNumber'],
        'country'     => $order->get_shipping_country() ?: 'NL',
        'streetName'  => $parts['street'],
      ];
      $city = $order->get_shipping_city();
      if (!empty($city)) {
        $body['city'] = $city;
      }

      $response = self::makeRequest(
        'PATCH',
        '/v1/shipments/' . $trunkrsNr . '/recipient',
        $body,
        10000
      );

      return !is_null($response)
        && !is_wp_error($response)
        && (int) $response['response']['code'] < 300;
    }

    /**
     * Removes a previously registered webhook.
     *
     * @param int $webhookId The webhook ID to remove.
     * @return bool Whether the removal succeeded.
     */
    public static function removeWebhook(int $webhookId): bool
    {
      $response = self::makeRequest(
        'DELETE',
        '/v1/webhooks/' . $webhookId,
        null,
        10000
      );

      return !is_null($response)
        && !is_wp_error($response)
        && (int) $response['response']['code'] < 300;
    }
  }
}
