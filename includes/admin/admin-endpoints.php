<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_AdminEndpoints')) {
  class TRUNKRS_WC_AdminEndpoints
  {
    const DOWNLOAD_LABEL_ACTION = 'trunkrs_wc_download-label';
    const BATCH_LABELS_ACTION = 'trunkrs_wc_batch-labels';
    const CANCEL_ACTION = 'trunkrs_wc_cancel';
    const RE_ANNOUNCE_ACTION    = 'trunkrs_wc_reannounce';
    const FORCE_ANNOUNCE_ACTION = 'trunkrs_wc_force-announce';
    const GET_ORDER_LOGS = 'trunkrs_wc_get-order-logs';

    const REGISTER_ACTION = 'trunkrs_wc_register-plugin';

    const UPDATE_USE_DARK_ACTION = 'trunkrs_wc_update-use-dark';
    const UPDATE_USE_TNT_LINKS_ACTION = 'trunkrs_wc_update-use-tnt-links';
    const UPDATE_USE_TNT_ACCOUNT_ACTION = 'trunkrs_wc_update-use-tnt-account';
    const UPDATE_USE_ALL_ORDERS_ARE_TRUNKRS = 'trunkrs_wc_update-use-all-orders-are-trunkrs';
    const UPDATE_USE_BIG_CHECKOUT_TEXT = 'trunkrs_wc_update-use-big-checkout-text';
    const UPDATE_USE_ORDER_RULES = 'trunkrs_wc_update-use-order-rules';
    const UPDATE_ORDER_RULES = 'trunkrs_wc_update-order-rules';
    const UPDATE_USE_SUB_RENEWALS = 'trunkrs_wc_update-use-sub-renewals';
    const UPDATE_USE_ORDER_NUMBER_REFERENCE = 'trunkrs_wc_update-use-order-number-reference';
    const REGISTER_WEBHOOK = 'trunkrs_wc_register-webhook';
    const REMOVE_WEBHOOK = 'trunkrs_wc_remove-webhook';
    const LIST_WEBHOOKS = 'trunkrs_wc_list-webhooks';
    const UPDATE_DATEPICKER = 'trunkrs_wc_update-datepicker';
    const UPDATE_SERVICE_LEVEL = 'trunkrs_wc_update-service-level';
    const UPDATE_PROOF_OF_DELIVERY = 'trunkrs_wc_update-proof-of-delivery';
    const UPDATE_SMS_FEATURE = 'trunkrs_wc_update-sms-feature';
    const UPDATE_MAX_DELIVERY_ATTEMPTS = 'trunkrs_wc_update-max-delivery-attempts';
    const UPDATE_MAX_TIME_OUTSIDE_FREEZER = 'trunkrs_wc_update-max-time-outside-freezer';
    const UPDATE_CUTOFF_TIME_OVERRIDE = 'trunkrs_wc_update-cutoff-time-override';
    const UPDATE_MAX_DAYS_AHEAD = 'trunkrs_wc_update-max-days-ahead';
    const UPDATE_CHECKOUT_TEXT = 'trunkrs_wc_update-checkout-text';
    const UPDATE_RECIPIENT = 'trunkrs_wc_update-recipient';
    const UPDATE_STATUS_MAPPING = 'trunkrs_wc_update-status-mapping';
    const DISCONNECT = 'trunkrs_wc_disconnect';
    const CLEAR_RATE_CACHE = 'trunkrs_wc_clear-rate-cache';
    const GET_PRICING_BRACKETS = 'trunkrs_wc_get-pricing-brackets';
    const ADD_PARCEL = 'trunkrs_wc_add-parcel';
    const CANCEL_PARCEL = 'trunkrs_wc_cancel-parcel';
    const DIAGNOSE_ANNOUNCEMENT = 'trunkrs_wc_diagnose';
    const UPDATE_CATEGORY_SERVICE_LEVELS = 'trunkrs_wc_update-category-service-levels';
    const UPDATE_POD_MIN_ORDER_TOTAL = 'trunkrs_wc_update-pod-min-order-total';
    const UPDATE_SMS_MIN_ORDER_TOTAL = 'trunkrs_wc_update-sms-min-order-total';
    const UPDATE_REQUIRE_AGE_CHECK      = 'trunkrs_wc_update-require-age-check';
    const UPDATE_AGE_CHECK_CATEGORY_IDS = 'trunkrs_wc_update-age-check-category-ids';
    const UPDATE_POD_CATEGORY_IDS       = 'trunkrs_wc_update-pod-category-ids';
    const UPDATE_SMS_CATEGORY_IDS       = 'trunkrs_wc_update-sms-category-ids';
    const UPDATE_CART_DARK_LOGO         = 'trunkrs_wc_update-cart-dark-logo';
    const UPDATE_CHECKOUT_DARK_LOGO     = 'trunkrs_wc_update-checkout-dark-logo';
    const UPDATE_CART_TEXT_COLOR        = 'trunkrs_wc_update-cart-text-color';
    const UPDATE_CHECKOUT_TEXT_COLOR    = 'trunkrs_wc_update-checkout-text-color';
    const UPDATE_DAY_SCHEDULE           = 'trunkrs_wc_update-day-schedule';
    const UPDATE_SHOW_IN_CART           = 'trunkrs_wc_update-show-in-cart';
    const UPDATE_ORDER_VALUE_AFTER_DISCOUNT = 'trunkrs_wc_update-order-value-after-discount';
    const UPDATE_PORTAL_PRICE_INCL_VAT      = 'trunkrs_wc_update-portal-price-incl-vat';
    const UPDATE_AUTO_SELECT            = 'trunkrs_wc_update-auto-select';

    /**
     * Returns the admin edit URL for an order, compatible with both legacy
     * post-based orders and HPOS (wc_get_edit_order_url added in WC 7.9).
     */
    private function getEditOrderUrl(int $orderId): string
    {
      if (function_exists('wc_get_edit_order_url')) {
        return wc_get_edit_order_url($orderId);
      }
      $order = wc_get_order($orderId);
      if ($order) {
        return $order->get_edit_order_url();
      }
      return admin_url('post.php?post=' . $orderId . '&action=edit');
    }

    /**
     * Guard for settings and connection actions, which are driven only by the
     * React app on the Trunkrs settings page. That page requires `manage_options`
     * (full administrator), so these actions do too, and they use their own nonce
     * that is never printed on order pages. A shop manager, who has
     * `manage_woocommerce` but not `manage_options`, cannot connect the shop to
     * another server, disconnect it, or change any setting.
     * Terminates with a 403 if either check fails.
     */
    private function requireSettingsPermission(): void
    {
      check_ajax_referer('trunkrs-wc-settings');
      if (!current_user_can('manage_options')) {
        wp_die('Insufficient permissions.', '', ['response' => 403]);
      }
    }

    /**
     * Guard for per-order actions (print a label, cancel, re-announce, add or
     * cancel a parcel, update the recipient). These are the day-to-day tasks of
     * a shop manager, so they keep the `manage_woocommerce` capability and the
     * order-page nonce. They never change the connection or plugin settings.
     * Terminates with a 403 if either check fails.
     */
    private function requireOrderPermission(): void
    {
      check_ajax_referer('trunkrs-wc-admin');
      if (!current_user_can('manage_woocommerce')) {
        wp_die('Insufficient permissions.', '', ['response' => 403]);
      }
    }

    /**
     * Rotates the webhook secret and re-registers the status and cancellation
     * webhooks with the portal so it signs its calls with the new secret.
     *
     * The new secret is adopted only once the portal holds it; on a portal error
     * reRegisterWebhooks rolls the portal back to the old secret and this keeps
     * the old secret and IDs, so delivery is never left broken and the two sides
     * never diverge. A leaked secret is therefore invalidated on a SUCCESSFUL
     * (re)connect; a failed attempt changes nothing and the merchant can retry
     * from the System tab. Best effort: never aborts the surrounding connect.
     */
    private function refreshWebhookSecret(): void
    {
      $oldSecret   = (string) (TRUNKRS_WC_Settings::getWebhookSecret() ?? '');
      $newSecret   = bin2hex(random_bytes(32));
      $callbackUrl = TRUNKRS_WC_Settings::getWebhookReceiverUrl();

      $ids = TRUNKRS_WC_Api::reRegisterWebhooks($callbackUrl, $newSecret, $oldSecret, ['onStateUpdate', 'onCancellation']);
      if ($ids !== null) {
        TRUNKRS_WC_Settings::setWebhookSecret($newSecret);
        TRUNKRS_WC_Settings::setWebhookIds($ids);
      }
    }


    // -------------------------------------------------------------------------
    // Request input. Every handler calls a permission guard first, so the nonce
    // is verified before any of these run; the sniffs cannot see that, hence the
    // targeted ignores here instead of in every handler.
    // -------------------------------------------------------------------------

    private function postString(string $key, string $default = ''): string
    {
      // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in requireSettingsPermission()/requireOrderPermission().
      return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : $default;
    }

    private function getString(string $key, string $default = ''): string
    {
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified in requireSettingsPermission()/requireOrderPermission().
      return isset($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : $default;
    }

    private function postUrl(string $key): string
    {
      // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in requireSettingsPermission()/requireOrderPermission().
      return isset($_POST[$key]) ? esc_url_raw(wp_unslash($_POST[$key])) : '';
    }

    /** Array input (form fields like statusMapping[CODE]=value), sanitized recursively. */
    private function postArray(string $key): array
    {
      // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in requireSettingsPermission()/requireOrderPermission().
      $raw = isset($_POST[$key]) ? map_deep(wp_unslash($_POST[$key]), 'sanitize_text_field') : [];
      return is_array($raw) ? $raw : [];
    }

    /** JSON input: returned unslashed; callers json_decode() and validate every value. */
    private function postJson(string $key, string $default): string
    {
      // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified in requireSettingsPermission()/requireOrderPermission(); JSON is decoded and validated by the caller.
      return isset($_POST[$key]) ? (string) wp_unslash($_POST[$key]) : $default;
    }

    public function __construct()
    {
      add_action('wp_ajax_' . self::REGISTER_ACTION, [$this, 'executeRegisterEndpoint']);
      add_action('wp_ajax_' . self::UPDATE_USE_DARK_ACTION, [$this, 'executeUpdateUseDarkEndpoint']);
      add_action('wp_ajax_' . self::UPDATE_USE_TNT_LINKS_ACTION, [$this, 'executeUpdateUseTnTLinksEndpoint']);
      add_action('wp_ajax_' . self::UPDATE_USE_TNT_ACCOUNT_ACTION, [$this, 'executeUpdateUseTnTAccountEndpoint']);
      add_action('wp_ajax_' . self::UPDATE_USE_ALL_ORDERS_ARE_TRUNKRS, [$this, 'executeUpdateUseAllOrdersAreTrunkrsEndpoint']);
      add_action('wp_ajax_' . self::UPDATE_USE_BIG_CHECKOUT_TEXT, [$this, 'executeUpdateUseBigCheckoutText']);
      add_action('wp_ajax_' . self::UPDATE_USE_ORDER_RULES, [$this, 'executeUpdateUseOrderRules']);
      add_action('wp_ajax_' . self::UPDATE_ORDER_RULES, [$this, 'executeUpdateOrderRuleSet']);
      add_action('wp_ajax_' . self::UPDATE_USE_SUB_RENEWALS, [$this, 'executeUpdateUseSubRenewals']);
      add_action('wp_ajax_' . self::UPDATE_USE_ORDER_NUMBER_REFERENCE, [$this, 'executeUpdateUseOrderNumberReference']);
      add_action('wp_ajax_' . self::REGISTER_WEBHOOK, [$this, 'executeRegisterWebhook']);
      add_action('wp_ajax_' . self::REMOVE_WEBHOOK, [$this, 'executeRemoveWebhook']);
      add_action('wp_ajax_' . self::LIST_WEBHOOKS, [$this, 'executeListWebhooks']);
      add_action('wp_ajax_' . self::UPDATE_DATEPICKER, [$this, 'executeUpdateDatepicker']);
      add_action('wp_ajax_' . self::UPDATE_SERVICE_LEVEL, [$this, 'executeUpdateServiceLevel']);
      add_action('wp_ajax_' . self::UPDATE_PROOF_OF_DELIVERY, [$this, 'executeUpdateProofOfDelivery']);
      add_action('wp_ajax_' . self::UPDATE_SMS_FEATURE, [$this, 'executeUpdateSmsFeature']);
      add_action('wp_ajax_' . self::UPDATE_MAX_DELIVERY_ATTEMPTS, [$this, 'executeUpdateMaxDeliveryAttempts']);
      add_action('wp_ajax_' . self::UPDATE_MAX_TIME_OUTSIDE_FREEZER, [$this, 'executeUpdateMaxTimeOutsideFreezer']);
      add_action('wp_ajax_' . self::UPDATE_CUTOFF_TIME_OVERRIDE, [$this, 'executeUpdateCutoffTimeOverride']);
      add_action('wp_ajax_' . self::UPDATE_MAX_DAYS_AHEAD, [$this, 'executeUpdateMaxDaysAhead']);
      add_action('wp_ajax_' . self::UPDATE_CHECKOUT_TEXT, [$this, 'executeUpdateCheckoutText']);
      add_action('wp_ajax_' . self::UPDATE_RECIPIENT, [$this, 'executeUpdateRecipientEndpoint']);
      add_action('wp_ajax_' . self::UPDATE_STATUS_MAPPING, [$this, 'executeUpdateStatusMapping']);
      add_action('wp_ajax_' . self::DISCONNECT, [$this, 'executeDisconnect']);
      add_action('wp_ajax_' . self::CLEAR_RATE_CACHE, [$this, 'executeClearRateCache']);
      add_action('wp_ajax_' . self::GET_PRICING_BRACKETS, [$this, 'executeGetPricingBrackets']);

      add_action('wp_ajax_' . self::DOWNLOAD_LABEL_ACTION, [$this, 'executeDownloadLabelEndpoint']);
      add_action('wp_ajax_' . self::BATCH_LABELS_ACTION, [$this, 'executeBatchLabelsEndpoint']);
      add_action('wp_ajax_' . self::CANCEL_ACTION, [$this, 'executeCancelEndpoint']);
      add_action('wp_ajax_' . self::RE_ANNOUNCE_ACTION,    [$this, 'executeAnnounceEndpoint']);
      add_action('wp_ajax_' . self::FORCE_ANNOUNCE_ACTION, [$this, 'executeForceAnnounceEndpoint']);
      add_action('wp_ajax_' . self::ADD_PARCEL, [$this, 'executeAddParcel']);
      add_action('wp_ajax_' . self::CANCEL_PARCEL, [$this, 'executeCancelParcel']);
      add_action('wp_ajax_' . self::GET_ORDER_LOGS, [$this, 'executeFindAuditLogEntries']);
      add_action('wp_ajax_' . self::UPDATE_CATEGORY_SERVICE_LEVELS, [$this, 'executeUpdateCategoryServiceLevels']);
      add_action('wp_ajax_' . self::UPDATE_POD_MIN_ORDER_TOTAL, [$this, 'executeUpdatePodMinOrderTotal']);
      add_action('wp_ajax_' . self::UPDATE_SMS_MIN_ORDER_TOTAL, [$this, 'executeUpdateSmsMinOrderTotal']);
      add_action('wp_ajax_' . self::UPDATE_REQUIRE_AGE_CHECK,      [$this, 'executeUpdateRequireAgeCheck']);
      add_action('wp_ajax_' . self::UPDATE_AGE_CHECK_CATEGORY_IDS, [$this, 'executeUpdateAgeCheckCategoryIds']);
      add_action('wp_ajax_' . self::UPDATE_POD_CATEGORY_IDS,  [$this, 'executeUpdatePodCategoryIds']);
      add_action('wp_ajax_' . self::UPDATE_SMS_CATEGORY_IDS,  [$this, 'executeUpdateSmsCategoryIds']);
      add_action('wp_ajax_' . self::UPDATE_CART_DARK_LOGO,      [$this, 'executeUpdateCartDarkLogo']);
      add_action('wp_ajax_' . self::UPDATE_CHECKOUT_DARK_LOGO,  [$this, 'executeUpdateCheckoutDarkLogo']);
      add_action('wp_ajax_' . self::UPDATE_CART_TEXT_COLOR,     [$this, 'executeUpdateCartTextColor']);
      add_action('wp_ajax_' . self::UPDATE_CHECKOUT_TEXT_COLOR, [$this, 'executeUpdateCheckoutTextColor']);
      add_action('wp_ajax_' . self::UPDATE_DAY_SCHEDULE,        [$this, 'executeUpdateDaySchedule']);
      add_action('wp_ajax_' . self::UPDATE_SHOW_IN_CART,        [$this, 'executeUpdateShowInCart']);
      add_action('wp_ajax_' . self::UPDATE_ORDER_VALUE_AFTER_DISCOUNT, [$this, 'executeUpdateOrderValueAfterDiscount']);
      add_action('wp_ajax_' . self::UPDATE_PORTAL_PRICE_INCL_VAT, [$this, 'executeUpdatePortalPriceInclVat']);
      add_action('wp_ajax_' . self::UPDATE_AUTO_SELECT,         [$this, 'executeUpdateAutoSelect']);
      add_action('wp_ajax_' . self::DIAGNOSE_ANNOUNCEMENT, [$this, 'executeDiagnoseAnnouncement']);

      add_action('admin_notices', [$this, 'renderOrderErrorNotice']);
    }

    public function executeRegisterEndpoint()
    {
      $this->requireSettingsPermission();

      $userAccessToken    = $this->postString('userAccessToken');
      $orgId              = $this->postString('organizationId');
      $portalBaseUrl      = $this->postUrl('portalBaseUrl');
      $portalApiBaseUrl   = $this->postUrl('portalApiBaseUrl');
      $portalFrontendUrl  = $this->postUrl('portalFrontendUrl');
      $metaBag            = $this->postArray('metaBag');

      // The connect form supplies the portal URLs, so accept only the known
      // Trunkrs hosts. This stops a store admin from pointing the integration
      // (and the order data and tokens that travel with it) at another server.
      if (
        !TRUNKRS_WC_Api::isAllowedPortalUrl($portalBaseUrl)
        || !TRUNKRS_WC_Api::isAllowedPortalUrl($portalApiBaseUrl)
        || !TRUNKRS_WC_Api::isAllowedPortalUrl($portalFrontendUrl)
      ) {
        wp_send_json(['error' => 'Invalid portal URL.'], 400);
        wp_die();
        return;
      }

      // A fresh callback token for this connection, sent to the portal below and
      // stored only after the portal accepts it (see after the response check),
      // so a failed connect does not leave the shop holding a token the portal
      // never received. A token that leaked from an earlier connection stops
      // being accepted once this one is stored.
      $callbackToken = bin2hex(random_bytes(32));

      // Call the portal API server-side (avoids CORS from the browser).
      $http     = new WP_Http();
      $response = $http->request(
        trailingslashit($portalBaseUrl) . 'integrations',
        [
          'method'  => 'POST',
          'timeout' => 15,
          'headers' => [
            'Authorization'    => 'Bearer ' . $userAccessToken,
            'X-Organization-Id' => $orgId,
            'Content-Type'     => 'application/json; charset=utf-8',
          ],
          'body' => wp_json_encode([
            'type'    => 'WooCommerce',
            'name'    => wp_parse_url(home_url(), PHP_URL_HOST),
            'version' => 1,
            'meta'    => array_merge(
              is_array($metaBag) ? $metaBag : [],
              [
                'callbackUrl'   => rest_url('trunkrs/v1/portal-callback'),
                'callbackToken' => $callbackToken,
              ]
            ),
          ]),
        ]
      );

      if (is_wp_error($response) || (int) $response['response']['code'] >= 300) {
        $code    = is_wp_error($response) ? 502 : (int) $response['response']['code'];
        $rawBody = is_wp_error($response) ? $response->get_error_message() : $response['body'];
        wp_send_json(['error' => 'Portal registration failed (HTTP ' . $code . ')', 'body' => $rawBody], $code >= 500 ? 502 : $code);
        wp_die();
        return;
      }

      $body          = json_decode($response['body']);
      $accessToken   = $body->accessToken   ?? '';
      $integrationId = $body->integrationId ?? '';
      $orgName       = $body->organizationName ?? '';

      // Clear stale caches from any previous connection (staging ↔ production switch).
      self::clearAllTrunkrsTransients();

      TRUNKRS_WC_Settings::setConfigured(true);
      TRUNKRS_WC_Settings::setAccessToken($accessToken);
      TRUNKRS_WC_Settings::setIntegrationDetails([
        'integrationId'    => $integrationId,
        'organizationId'   => $orgId,
        'organizationName' => $orgName,
        'portalFrontendUrl' => $portalFrontendUrl,
        'portalBaseUrl'    => $portalBaseUrl,
      ]);

      // The portal accepted the registration with the new callback token, so
      // store it now (not before: a failed connect must not leave us holding a
      // token the portal never received).
      TRUNKRS_WC_Settings::setCallbackToken($callbackToken);

      // Rotate the webhook secret and re-register the webhooks with it, so a
      // secret that leaked from an earlier connection no longer validates inbound
      // webhooks once a connect succeeds. Best effort: never block the connect.
      $this->refreshWebhookSecret();

      // Fetch the merchant's plan from the portal to set the default service level.
      // GET /organizations returns an array; find the org matching $orgId.
      if (!empty($portalApiBaseUrl) && !empty($userAccessToken) && !empty($orgId)) {
        $orgResp = $http->request(
          trailingslashit($portalApiBaseUrl) . 'organizations',
          [
            'method'  => 'GET',
            'timeout' => 10,
            'headers' => [
              'Authorization'     => 'Bearer ' . $userAccessToken,
              'x-organization-id' => $orgId,
            ],
          ]
        );

        if (!is_wp_error($orgResp) && (int) $orgResp['response']['code'] === 200) {
          $orgBody = json_decode($orgResp['body'], true);
          $org = null;

          if (is_array($orgBody)) {
            if (isset($orgBody[0])) {
              // Array — find matching org or fall back to first.
              foreach ($orgBody as $item) {
                if (($item['organizationId'] ?? '') === $orgId) {
                  $org = $item;
                  break;
                }
              }
              if (!$org) $org = $orgBody[0];
            } else {
              $org = $orgBody; // single-object response
            }
          }

          if ($org) {
            // Root org has no parentOrganizationId; sub-orgs cannot change their plan.
            $parentOrgId = $org['parentOrganizationId'] ?? null;
            TRUNKRS_WC_Settings::setIsRootOrganization(empty($parentOrgId));

            $productType = $org['productType'] ?? null;
            // productType is { "NL": "SameDay"|"NextDay", "BE": ... } — NL takes priority.
            $planName = is_array($productType)
              ? ($productType['NL'] ?? $productType['BE'] ?? reset($productType))
              : null;

            if (!empty($planName)) {
              TRUNKRS_WC_Settings::setMerchantPlan((string) $planName);

              // Map portal plan → plugin service level for the default.
              $levelMap = [
                'SameDayFood'   => 'SAME_DAY_FOOD',
                'SameDayFrozen' => 'SAME_DAY_FROZEN_FOOD',
                'SameDay'       => 'SAME_DAY',
                'NextDay'       => 'SAME_DAY',
              ];
              if (isset($levelMap[$planName])) {
                TRUNKRS_WC_Settings::setDefaultServiceLevel($levelMap[$planName]);
              }
            }
          }
        }
      }

      wp_send_json([
        'integrationId'   => $integrationId,
        'organizationName' => $orgName,
        'accessToken'     => $accessToken,
      ]);
      wp_die();
    }

    public function executeUpdateUseDarkEndpoint()
    {
      $this->requireSettingsPermission();
      $useDark = $this->postString('isDarkLogo') === 'true';

      TRUNKRS_WC_Settings::setUseDark($useDark);

      status_header(204);
      wp_die();
    }

    public function executeUpdateUseTnTLinksEndpoint()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('isEmailLinksEnabled') === 'true';

      TRUNKRS_WC_Settings::setUseEmailLink($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateUseTnTAccountEndpoint()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('isAccountTrackTraceEnabled') === 'true';

      TRUNKRS_WC_Settings::setUseAccountActions($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateUseAllOrdersAreTrunkrsEndpoint()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('isAllOrdersAreTrunkrsEnabled') === 'true';

      TRUNKRS_WC_Settings::setUseAllOrdersAreTrunkrs($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateUseOrderNumberReference()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('isOrderNumberReferenceEnabled') === 'true';

      TRUNKRS_WC_Settings::setOrderNumberReferenceEnabled($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateUseBigCheckoutText() {
      $this->requireSettingsPermission();
      $value = $this->postString('isUseBigTextEnabled') === 'true';

      TRUNKRS_WC_Settings::setIsBigCheckoutTextEnabled($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateUseOrderRules() {
      $this->requireSettingsPermission();
      $value = $this->postString('isOrderRulesEnabled') === 'true';

      TRUNKRS_WC_Settings::setIsRuleEngineEnabled($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateUseSubRenewals() {
      $this->requireSettingsPermission();
      $value = $this->postString('isSubRenewalsEnabled') === 'true';

      TRUNKRS_WC_Settings::setUseSubscriptionRenewals($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateOrderRuleSet() {
      $this->requireSettingsPermission();
      $value = $this->postString('orderRules');

      TRUNKRS_WC_Settings::setRules($value);

      status_header(204);
      wp_die();
    }

    public function executeFindAuditLogEntries() {
      $this->requireSettingsPermission();
      $entries = TRUNKRS_WC_AuditLog::findLatestAuditLogs();

      wp_send_json($entries);
      wp_die();
    }

    public function executeRegisterWebhook()
    {
      $this->requireSettingsPermission();
      // Generate a cryptographically random secret if none is stored yet.
      $secret = TRUNKRS_WC_Settings::getWebhookSecret();
      if (empty($secret)) {
        $secret = bin2hex(random_bytes(32));
        TRUNKRS_WC_Settings::setWebhookSecret($secret);
      }

      $callbackUrl = TRUNKRS_WC_Settings::getWebhookReceiverUrl();

      // Register onStateUpdate (delivery progress) and onCancellation (portal/Trunkrs-initiated cancel).
      $webhookIds = TRUNKRS_WC_Settings::getWebhookIds();

      foreach (['onStateUpdate', 'onCancellation'] as $event) {
        if (empty($webhookIds[$event])) {
          $result = TRUNKRS_WC_Api::registerWebhookRaw($callbackUrl, $secret, $event);

          if ($result['error'] !== null) {
            wp_send_json(['error' => $result['error'], 'body' => $result['body']], 502);
            wp_die();
            return;
          }

          $webhookIds[$event] = $result['id'];
        }
      }

      TRUNKRS_WC_Settings::setWebhookIds($webhookIds);

      wp_send_json([
        'webhookIds' => $webhookIds,
        'webhookUrl' => $callbackUrl,
      ]);
      wp_die();
    }

    public function executeRemoveWebhook()
    {
      $this->requireSettingsPermission();
      $webhookIds = TRUNKRS_WC_Settings::getWebhookIds();

      foreach ($webhookIds as $event => $id) {
        if (!empty($id)) {
          TRUNKRS_WC_Api::removeWebhook((int) $id);
        }
      }

      TRUNKRS_WC_Settings::setWebhookIds([]);

      status_header(204);
      wp_die();
    }

    public function executeListWebhooks()
    {
      $this->requireSettingsPermission();

      $webhooks = TRUNKRS_WC_Api::listWebhooks();

      // Sync the locally stored webhook IDs with what's actually on the Trunkrs platform.
      $webhookIds = [];
      foreach ($webhooks as $wh) {
        if (!empty($wh->event) && !empty($wh->id)) {
          $webhookIds[$wh->event] = $wh->id;
        }
      }
      TRUNKRS_WC_Settings::setWebhookIds($webhookIds);

      wp_send_json([
        'webhookIds' => $webhookIds,
        'webhooks'   => $webhooks,
      ]);
      wp_die();
    }

    public function executeUpdateDatepicker()
    {
      $this->requireSettingsPermission();
      $enabled = $this->postString('isNativeDatepickerEnabled', 'true') === 'true';

      TRUNKRS_WC_Settings::setNativeDatepickerEnabled($enabled);

      status_header(204);
      wp_die();
    }

    public function executeUpdateServiceLevel()
    {
      $this->requireSettingsPermission();
      $allowed = ['SAME_DAY', 'SAME_DAY_FOOD', 'SAME_DAY_FROZEN_FOOD'];
      $value   = $this->postString('serviceLevel', 'SAME_DAY');

      if (in_array($value, $allowed, true)) {
        TRUNKRS_WC_Settings::setDefaultServiceLevel($value);
      }

      status_header(204);
      wp_die();
    }

    public function executeUpdateProofOfDelivery()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('requireProofOfDelivery', 'false') === 'true';

      TRUNKRS_WC_Settings::setRequireProofOfDelivery($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateSmsFeature()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('usesSmsFeature', 'false') === 'true';

      TRUNKRS_WC_Settings::setUsesSmsFeature($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateMaxDeliveryAttempts()
    {
      $this->requireSettingsPermission();
      $value = (int) $this->postString('maxDeliveryAttempts', '3');

      TRUNKRS_WC_Settings::setMaxDeliveryAttempts($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateMaxTimeOutsideFreezer()
    {
      $this->requireSettingsPermission();
      $value = (int) $this->postString('maxTimeOutsideFreezer', '15');

      TRUNKRS_WC_Settings::setMaxTimeOutsideFreezer($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateCutoffTimeOverride()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('cutoffTimeOverride', '');

      if (!empty($value) && !preg_match('/^\d{2}:\d{2}$/', $value)) {
        status_header(400);
        wp_die('Invalid time format. Use HH:MM.');
      }

      TRUNKRS_WC_Settings::setCutoffTimeOverride($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateMaxDaysAhead()
    {
      $this->requireSettingsPermission();
      $value = (int) $this->postString('maxDaysAhead', '0');

      TRUNKRS_WC_Settings::setMaxDaysAhead($value);

      status_header(204);
      wp_die();
    }

    public function executeClearRateCache(): void
    {
      $this->requireSettingsPermission();
      self::clearAllTrunkrsTransients();
      status_header(204);
      wp_die();
    }

    /**
     * Deletes all Trunkrs transient caches (shipping rates, timeslots,
     * serviceable areas). Called on disconnect, connect, and manual cache clear
     * so environment switches always start fresh.
     */
    public static function clearAllTrunkrsTransients(): void
    {
      global $wpdb;
      $prefixes = [
        '_transient_trunkrs_wc_shipping_rates_',
        '_transient_timeout_trunkrs_wc_shipping_rates_',
        '_transient_trunkrs_wc_timeslots_',
        '_transient_timeout_trunkrs_wc_timeslots_',
        '_transient_trunkrs_wc_serviceable_area_',
        '_transient_timeout_trunkrs_wc_serviceable_area_',
        // WC caches calculate_shipping() results in global wc_ship_* transients
        // shared across all sessions. Clear these too so stale rates are not served.
        '_transient_wc_ship_',
        '_transient_timeout_wc_ship_',
      ];
      foreach ($prefixes as $prefix) {
        $like = $wpdb->esc_like($prefix) . '%';
        // Bulk delete of our own (and WC's shipping) transients by prefix: no WP API does this.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query($wpdb->prepare(
          "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
          $like,
        ));
      }
      // Also clear shipping from any active WC session so logged-in users
      // get fresh rates immediately without needing to log out.
      // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
      $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->prefix}woocommerce_sessions WHERE session_value LIKE %s",
        '%' . $wpdb->esc_like('shipping_for_package') . '%'
      ));
    }

    public function executeGetPricingBrackets(): void
    {
      $this->requireSettingsPermission();

      $brackets = [];

      // Use a known-serviceable postal code per country so the portal's
      // mandatory service-area check passes.
      $defaultPostalCodes = ['NL' => '1011', 'BE' => '2000'];

      // The portal returns the configured brackets in the integration meta
      // (CROCS-1219). Show those exactly, per schedule.
      $hasExactPricing = false;
      foreach ($defaultPostalCodes as $country => $defaultPostalCode) {
        $rateResponse = TRUNKRS_WC_Api::getShippingRates($country, 0, $defaultPostalCode);
        $schedules    = $rateResponse['integration']['pricing'] ?? null;
        if (!is_array($schedules)) {
          continue;
        }
        $hasExactPricing = true;
        foreach ($schedules as $schedule) {
          if (($schedule['country'] ?? '') !== $country) {
            continue;
          }
          foreach ((array) ($schedule['pricing'] ?? []) as $bracket) {
            $brackets[] = [
              'orderValue' => (float) ($bracket['orderValue'] ?? 0),
              'price'      => (float) ($bracket['price'] ?? 0),
              'country'    => $country,
              'exact'      => true,
              'days'       => array_map('intval', (array) ($schedule['days'] ?? [])),
              'startTime'  => (string) ($schedule['startTime'] ?? ''),
              'endTime'    => (string) ($schedule['endTime'] ?? ''),
            ];
          }
        }
      }

      if ($hasExactPricing) {
        wp_send_json($brackets);
        wp_die();
      }

      // Portal without pricing in the meta: probe a range of order values to
      // detect where the price changes. This only shows the probe value at or
      // above each real threshold, so the UI labels it as indicative.
      // getShippingRates() caches each result for 5 minutes.
      $probeValues = [0, 25, 50, 75, 100, 150, 200, 500, 1000];
      foreach ($defaultPostalCodes as $country => $defaultPostalCode) {
        $lastPrice = null;
        foreach ($probeValues as $value) {
          $rateResponse = TRUNKRS_WC_Api::getShippingRates($country, $value, $defaultPostalCode);
          $rates = $rateResponse['rates'] ?? [];
          if (empty($rates)) {
            continue;
          }
          $price = (float) $rates[0]['price'];
          if ($price !== $lastPrice) {
            $brackets[] = ['orderValue' => $value, 'price' => $price, 'country' => $country, 'exact' => false];
            $lastPrice = $price;
          }
        }
      }

      wp_send_json($brackets);
      wp_die();
    }

    public function executeUpdateStatusMapping(): void
    {
      $this->requireSettingsPermission();

      // Expect statusMapping[STATE_CODE]=wc_status posted as form fields.
      $raw     = $this->postArray('statusMapping');
      $mapping = is_array($raw) ? $raw : [];

      TRUNKRS_WC_Settings::setStatusMapping($mapping);

      status_header(204);
      wp_die();
    }

    public function executeUpdateCheckoutText(): void
    {
      $this->requireSettingsPermission();
      $text = $this->postString('checkoutText', '');
      TRUNKRS_WC_Settings::setCheckoutText($text);
      wp_send_json_success();
    }

    public function executeUpdateDaySchedule(): void
    {
      $this->requireSettingsPermission();
      $raw = $this->postArray('daySchedule');
      TRUNKRS_WC_Settings::setDaySchedule(is_array($raw) ? $raw : []);
      wp_send_json_success();
    }

    public function executeUpdateShowInCart(): void
    {
      $this->requireSettingsPermission();
      $value = $this->postString('showInCart', 'true') === 'true';
      TRUNKRS_WC_Settings::setShowInCart($value);
      status_header(204);
      wp_die();
    }

    public function executeUpdatePortalPriceInclVat(): void
    {
      $this->requireSettingsPermission();
      $value = $this->postString('portalPriceInclVat', 'false') === 'true';
      TRUNKRS_WC_Settings::setPortalPriceInclVat($value);
      // WooCommerce caches calculated shipping per package.
      self::clearAllTrunkrsTransients();
      status_header(204);
      wp_die();
    }

    public function executeUpdateOrderValueAfterDiscount(): void
    {
      $this->requireSettingsPermission();
      $value = $this->postString('orderValueAfterDiscount', 'true') === 'true';
      TRUNKRS_WC_Settings::setOrderValueAfterDiscount($value);
      // Cached rates were fetched with the old order value.
      self::clearAllTrunkrsTransients();
      status_header(204);
      wp_die();
    }

    public function executeUpdateAutoSelect(): void
    {
      $this->requireSettingsPermission();
      $value = $this->postString('autoSelectTrunkrs', 'false') === 'true';
      TRUNKRS_WC_Settings::setAutoSelectEnabled($value);
      status_header(204);
      wp_die();
    }

    /**
     * Streams the PDF label for a single shipment.
     * GET param: trunkrsNr
     */
    public function executeDownloadLabelEndpoint()
    {
      $this->requireOrderPermission();

      $trunkrsNr = $this->getString('trunkrsNr', '');

      if (empty($trunkrsNr)) {
        wp_die('Missing trunkrsNr.');
      }

      $pdf = TRUNKRS_WC_Api::getLabel($trunkrsNr);

      // Right after announcing, the portal may still be generating the label.
      if (empty($pdf)) {
        sleep(2);
        $pdf = TRUNKRS_WC_Api::getLabel($trunkrsNr);
      }

      if (empty($pdf)) {
        wp_die('Could not retrieve label from Trunkrs. Please try again.');
      }

      header('Content-Type: application/pdf');
      header(sprintf('Content-Disposition: inline; filename="%s.pdf"', sanitize_file_name($trunkrsNr)));
      header('Content-Length: ' . strlen($pdf));
      header('Cache-Control: no-store, no-cache');
      // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary label file, not HTML.
      echo $pdf;
      exit;
    }

    /**
     * Streams a single combined PDF for multiple shipments (batch print).
     * GET param: orderIds — comma-separated list of WooCommerce order IDs.
     */
    public function executeBatchLabelsEndpoint()
    {
      $this->requireOrderPermission();

      // Accept trunkrsNrs directly (from the order detail page) or fall back
      // to orderIds (from the bulk-action path) for backwards compatibility.
      $rawNrs = $this->getString('trunkrsNrs', '');
      if (!empty($rawNrs)) {
        $trunkrsNrs = array_values(array_filter(array_map('sanitize_text_field', explode(',', $rawNrs))));
      } else {
        $raw      = $this->getString('orderIds', '');
        $orderIds = array_filter(array_map('intval', explode(',', $raw)));

        if (empty($orderIds)) {
          wp_die('No order IDs provided.');
        }

        $trunkrsNrs = [];
        foreach ($orderIds as $orderId) {
          $trunkrsOrder = new TRUNKRS_WC_Order($orderId);
          if ($trunkrsOrder->isTrunkrsOrder && !empty($trunkrsOrder->trunkrsNr) && !$trunkrsOrder->isCancelled) {
            $trunkrsNrs[] = $trunkrsOrder->trunkrsNr;
          }
        }
      }

      if (empty($trunkrsNrs)) {
        wp_die('No active Trunkrs shipments found for the selected orders.');
      }

      $pdf = TRUNKRS_WC_Api::getBatchLabels($trunkrsNrs);
      if (empty($pdf)) {
        sleep(2);
        $pdf = TRUNKRS_WC_Api::getBatchLabels($trunkrsNrs);
      }

      if (empty($pdf)) {
        wp_die('Could not retrieve labels from Trunkrs. Please try again.');
      }

      header('Content-Type: application/pdf');
      header(sprintf('Content-Disposition: attachment; filename="trunkrs-labels-%s.pdf"', wp_date('Y-m-d', null, new DateTimeZone('Europe/Amsterdam'))));
      header('Content-Length: ' . strlen($pdf));
      header('Cache-Control: no-store, no-cache');
      // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary label file, not HTML.
      echo $pdf;
      exit;
    }

    /**
     * Pushes the current WC order shipping address to Trunkrs.
     * GET param: orderId
     */
    public function executeUpdateRecipientEndpoint()
    {
      $this->requireOrderPermission();

      $orderId      = (int) $this->getString('orderId', '0');
      $trunkrsOrder = new TRUNKRS_WC_Order($orderId);

      if (!$trunkrsOrder->isTrunkrsOrder || empty($trunkrsOrder->trunkrsNr)) {
        wp_die('Not a Trunkrs order or missing shipment number.');
      }

      if ($trunkrsOrder->isCancelled) {
        wp_die('Cannot update recipient on a cancelled shipment.');
      }

      // Verify the new address is within the Trunkrs delivery area before
      // sending the PATCH. isServiceableArea() fails open on auth errors,
      // so only a confirmed 404 (area not found) blocks the update.
      $postcode = $trunkrsOrder->order->get_shipping_postcode();
      $country  = $trunkrsOrder->order->get_shipping_country() ?: 'NL';
      if (!TRUNKRS_WC_Api::isServiceableArea($country, $postcode)) {
        wp_safe_redirect(add_query_arg('trunkrs_error', 'not_serviceable', $this->getEditOrderUrl($orderId)));
        exit;
      }

      $success = TRUNKRS_WC_Api::updateRecipient($trunkrsOrder->trunkrsNr, $trunkrsOrder->order);

      if (!$success) {
        wp_die('Failed to update recipient on the Trunkrs platform. Please try again.');
      }

      wp_safe_redirect($this->getEditOrderUrl($orderId));
      exit;
    }

    public function executeDisconnect()
    {
      $this->requireSettingsPermission();

      TRUNKRS_WC_Settings::setConfigured(false);
      TRUNKRS_WC_Settings::setAccessToken('');
      TRUNKRS_WC_Settings::setIntegrationDetails([]);
      TRUNKRS_WC_Settings::setWebhookIds([]);

      // Clear the connection secrets so they cannot be reused against a later
      // connection. A fresh connect generates new ones.
      TRUNKRS_WC_Settings::clearWebhookSecret();
      TRUNKRS_WC_Settings::clearCallbackToken();

      // Clear all environment-specific transient caches so a reconnect to a
      // different environment (staging ↔ production) starts with fresh data.
      self::clearAllTrunkrsTransients();

      status_header(204);
      wp_die();
    }

    public function executeCancelEndpoint() {
      $this->requireOrderPermission();
      $orderId = (int) $this->getString('orderId');
      $order = new TRUNKRS_WC_Order($orderId);

      $order->cancelShipment();

      wp_safe_redirect($this->getEditOrderUrl($orderId));
      exit;
    }

    public function executeAnnounceEndpoint() {
      $this->requireOrderPermission();
      $orderId = (int) $this->getString('orderId');
      $order = new TRUNKRS_WC_Order($orderId);

      // A second click (or a reloaded link) must not duplicate a live shipment.
      if (!$order->hasActiveShipment()) {
        $order->announceShipment(true);
      }

      wp_safe_redirect($this->getEditOrderUrl($orderId));
      exit;
    }

    public function executeForceAnnounceEndpoint(): void
    {
      $this->requireOrderPermission();
      $orderId = (int) $this->getString('orderId');
      $order   = new TRUNKRS_WC_Order($orderId);

      if (!$order->hasActiveShipment()) {
        $order->announceShipment(true, true);
      }

      wp_safe_redirect($this->getEditOrderUrl($orderId));
      exit;
    }

    public function executeAddParcel() {
      $this->requireOrderPermission();
      $orderId = (int) $this->getString('orderId');
      $order   = new TRUNKRS_WC_Order($orderId);

      // Block the request if the order's delivery date has already passed —
      // the portal will have no available timeslot to assign to the extra parcel.
      $deliveryTs = (int) TRUNKRS_WC_Utils::getOrderMeta($order->order, '_trunkrs_wc_delivery_date_ts');
      if ($deliveryTs > 0 && (int) gmdate('Ymd', $deliveryTs) < (int) wp_date('Ymd', null, new DateTimeZone('Europe/Amsterdam'))) {
        wp_safe_redirect(add_query_arg('trunkrs_error', 'timeslot_expired', $this->getEditOrderUrl($orderId)));
        exit;
      }

      $order->addParcel();

      wp_safe_redirect($this->getEditOrderUrl($orderId));
      exit;
    }

    public function executeCancelParcel() {
      $this->requireOrderPermission();
      $orderId   = (int) $this->getString('orderId');
      $trunkrsNr = $this->getString('trunkrsNr');
      $order     = new TRUNKRS_WC_Order($orderId);

      $order->cancelParcel($trunkrsNr);

      wp_safe_redirect($this->getEditOrderUrl($orderId));
      exit;
    }

    public function executeUpdateCategoryServiceLevels()
    {
      $this->requireSettingsPermission();

      $raw   = $this->postJson('categoryServiceLevels', '[]');
      $rules = json_decode($raw, true);

      if (!is_array($rules)) {
        wp_send_json(['error' => 'Invalid data'], 400);
        wp_die();
        return;
      }

      TRUNKRS_WC_Settings::setCategoryServiceLevels($rules);
      wp_send_json(['success' => true]);
      wp_die();
    }

    public function executeUpdatePodMinOrderTotal()
    {
      $this->requireSettingsPermission();

      $value = (float) $this->postString('podMinOrderTotal', '0');
      TRUNKRS_WC_Settings::setPodMinOrderTotal($value);
      wp_send_json(['success' => true]);
      wp_die();
    }

    public function executeUpdateSmsMinOrderTotal()
    {
      $this->requireSettingsPermission();

      $value = (float) $this->postString('smsMinOrderTotal', '0');
      TRUNKRS_WC_Settings::setSmsMinOrderTotal($value);
      wp_send_json(['success' => true]);
      wp_die();
    }

    public function executeUpdateRequireAgeCheck()
    {
      $this->requireSettingsPermission();
      $value = $this->postString('requireAgeCheck', 'false') === 'true';

      TRUNKRS_WC_Settings::setRequireAgeCheck($value);

      status_header(204);
      wp_die();
    }

    public function executeUpdateAgeCheckCategoryIds()
    {
      $this->requireSettingsPermission();

      $raw = $this->postJson('ageCheckCategoryIds', '[]');
      $ids = json_decode($raw, true);

      if (!is_array($ids)) {
        wp_send_json(['error' => 'Invalid data'], 400);
        wp_die();
        return;
      }

      TRUNKRS_WC_Settings::setAgeCheckCategoryIds($ids);
      wp_send_json(['success' => true]);
      wp_die();
    }

    public function executeUpdatePodCategoryIds()
    {
      $this->requireSettingsPermission();

      $raw = $this->postJson('podCategoryIds', '[]');
      $ids = json_decode($raw, true);

      if (!is_array($ids)) {
        wp_send_json(['error' => 'Invalid data'], 400);
        wp_die();
        return;
      }

      TRUNKRS_WC_Settings::setPodCategoryIds($ids);
      wp_send_json(['success' => true]);
      wp_die();
    }

    public function executeUpdateSmsCategoryIds()
    {
      $this->requireSettingsPermission();

      $raw = $this->postJson('smsCategoryIds', '[]');
      $ids = json_decode($raw, true);

      if (!is_array($ids)) {
        wp_send_json(['error' => 'Invalid data'], 400);
        wp_die();
        return;
      }

      TRUNKRS_WC_Settings::setSmsCategoryIds($ids);
      wp_send_json(['success' => true]);
      wp_die();
    }

    public function executeUpdateCartDarkLogo()
    {
      $this->requireSettingsPermission();
      TRUNKRS_WC_Settings::setCartUseDarkLogo($this->postString('cartUseDarkLogo', '') === 'true');
      status_header(204);
      wp_die();
    }

    public function executeUpdateCheckoutDarkLogo()
    {
      $this->requireSettingsPermission();
      TRUNKRS_WC_Settings::setCheckoutUseDarkLogo($this->postString('checkoutUseDarkLogo', '') === 'true');
      status_header(204);
      wp_die();
    }

    public function executeUpdateCartTextColor()
    {
      $this->requireSettingsPermission();
      $color = sanitize_hex_color($this->postString('cartTextColor')) ?? '#555555';
      TRUNKRS_WC_Settings::setCartTextColor($color);
      status_header(204);
      wp_die();
    }

    public function executeUpdateCheckoutTextColor()
    {
      $this->requireSettingsPermission();
      $color = sanitize_hex_color($this->postString('checkoutTextColor')) ?? '#555555';
      TRUNKRS_WC_Settings::setCheckoutTextColor($color);
      status_header(204);
      wp_die();
    }

    /**
     * Shows an admin notice on the order edit page when a redirect-based
     * action encountered a recoverable error (expired timeslot, address not
     * serviceable, etc.).
     */
    /**
     * Diagnostic endpoint: makes a read-only GET /v1/webhooks call to the
     * Trunkrs portal and returns the raw HTTP response. Use this to verify
     * connectivity and auth without any side effects.
     *
     * Call from the browser console on the WooCommerce → Trunkrs settings page:
     *
     *   const cfg = window.trunkrsAdminConfig;
     *   fetch(ajaxurl, {
     *     method: 'POST',
     *     headers: {'Content-Type': 'application/x-www-form-urlencoded'},
     *     body: new URLSearchParams({ action: 'trunkrs_wc_diagnose', _ajax_nonce: cfg.nonce })
     *   }).then(r => r.json()).then(console.log);
     */
    public function executeDiagnoseAnnouncement(): void
    {
      $this->requireSettingsPermission();

      $details     = TRUNKRS_WC_Settings::getIntegrationDetails();
      $portalBase  = is_array($details) ? rtrim($details['portalBaseUrl'] ?? '', '/') : '';
      $accessToken = TRUNKRS_WC_Settings::getAccessToken();

      // Same guard as makeRequest(): never send the integration token to a host
      // that is not an allowed Trunkrs portal, even if one was stored earlier.
      if (empty($portalBase) || !TRUNKRS_WC_Api::isAllowedPortalUrl($portalBase)) {
        wp_send_json(['error' => 'Invalid portal URL.'], 400);
        wp_die();
        return;
      }

      $url     = $portalBase . '/v1/webhooks';
      $start   = microtime(true);
      $http    = new WP_Http();
      $response = null;
      $wpError  = null;

      try {
        $response = $http->request($url, [
          'method'  => 'GET',
          'timeout' => 15,
          'headers' => [
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type'  => 'application/json; charset=utf-8',
          ],
        ]);
      } catch (Exception $e) {
        $wpError = $e->getMessage();
      }

      $elapsed = round((microtime(true) - $start) * 1000);

      if (is_wp_error($response)) {
        $wpError  = $response->get_error_message();
        $response = null;
      }

      wp_send_json([
        'portal_url'           => $url,
        'access_token_present' => !empty($accessToken),
        'elapsed_ms'           => $elapsed,
        'wp_error'             => $wpError,
        'http_code'            => $response ? (int) $response['response']['code'] : null,
        'http_message'         => $response ? ($response['response']['message'] ?? '') : null,
        'body'                 => $response ? $response['body'] : null,
      ]);

      wp_die();
    }

    public function renderOrderErrorNotice(): void
    {
      // Display-only flag from our own redirect, matched against a whitelist below.
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      $error = isset($_GET['trunkrs_error']) ? sanitize_key(wp_unslash($_GET['trunkrs_error'])) : '';
      if (empty($error)) {
        return;
      }

      switch ($error) {
        case 'timeslot_expired':
          $message = __('Trunkrs: Cannot add an extra parcel. The delivery date for this order has already passed. The portal has no available timeslot to assign.', 'trunkrs-same-day-delivery-v2');
          break;

        case 'not_serviceable':
          $message = __('Trunkrs: The new shipping address is outside the Trunkrs delivery area. The shipment address has not been updated. Please correct the address and try again.', 'trunkrs-same-day-delivery-v2');
          break;

        default:
          return;
      }

      printf(
        '<div class="notice notice-error is-dismissible"><p>%s</p></div>',
        esc_html($message)
      );
    }
  }
}

new TRUNKRS_WC_AdminEndpoints();


