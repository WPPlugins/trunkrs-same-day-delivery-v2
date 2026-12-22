<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_Settings')) {
  class TRUNKRS_WC_Settings
  {
    const PRODUCTION_TRACK_TRACE_URL = 'https://parcel.trunkrs.nl/';
    const STAGING_TRACK_TRACE_URL = 'https://parcel-v2-staging.trunkrs.app/';

    public const OPTION_KEY = 'trunkrs_wc_settings';

    /**
     * Option used by v1 ("Trunkrs for WooCommerce") and the pre-release v2 builds.
     * Read once to carry the settings over, and left in place for v1.
     */
    public const LEGACY_OPTION_KEY = 'wc_tr_plugin-settings';

    /**
     * @var array|null
     */
    private static $_options = null;

    private static function getOptions(): array
    {
      if (!self::$_options) {
        $storedOption = get_option(self::OPTION_KEY);
        if ($storedOption === false) {
          $storedOption = get_option(self::LEGACY_OPTION_KEY);
          if (!empty($storedOption)) {
            add_option(self::OPTION_KEY, $storedOption);
          }
        }
        self::$_options = self::resolveSelectionConflict(empty($storedOption) ? [] : $storedOption);
      }

      return self::$_options;
    }

    /**
     * "All orders are for Trunkrs" and the order selection rules exclude each other in the UI,
     * but settings copied from v1 can have both on, which locks both switches. Keep the rule
     * engine when rules are configured (an empty rule set would match nothing), otherwise keep
     * all-orders, and persist the result so the stored settings are consistent again.
     */
    private static function resolveSelectionConflict(array $options): array
    {
      if (empty($options['useAllOrdersAreTrunkrs']) || empty($options['isRuleEngineEnabled'])) {
        return $options;
      }

      if (!empty($options['orderRules'])) {
        $options['useAllOrdersAreTrunkrs'] = false;
      } else {
        $options['isRuleEngineEnabled'] = false;
      }

      update_option(self::OPTION_KEY, $options);

      return $options;
    }

    private static function getSingleOption(string $key)
    {
      $options = self::getOptions();

      return array_key_exists($key, $options) ? $options[$key] : null;
    }

    private static function pushOption(string $key, $value)
    {
      $options = self::getOptions();
      $options[$key] = $value;

      update_option(self::OPTION_KEY, $options);
      self::$_options = $options;
    }

    /**
     * Gets the Track & Trace base URL for the current environment.
     * Derived from the connected portal URL: staging portal → staging T&T, production portal → production T&T.
     * @return string
     */
    public static function getTrackTraceBaseUrl(): string
    {
      $details   = self::getIntegrationDetails();
      $portalUrl = is_array($details) ? ($details['portalFrontendUrl'] ?? '') : '';
      $isStaging = stripos($portalUrl, 'staging') !== false;
      return $isStaging ? self::STAGING_TRACK_TRACE_URL : self::PRODUCTION_TRACK_TRACE_URL;
    }

    /**
     * Reflects whether the plugin has been configured.
     * True when the explicit flag is set, OR when an access token and
     * integration ID are both present (survives flag resets).
     * @return bool Value reflecting config status
     */
    public static function isConfigured(): bool
    {
      if (self::getSingleOption('isConfigured') === true) {
        return true;
      }

      $token   = self::getSingleOption('accessToken');
      $details = self::getSingleOption('integrationDetails');
      $hasDetails = is_array($details) && !empty($details['integrationId']);

      return !empty($token) && $hasDetails;
    }

    /**
     * Reflects whether the order rule engine is enabled.
     * @return bool Value reflecting whether rule engine is enabled.
     */
    public static function isRuleEngineEnabled(): bool
    {
      return self::getSingleOption('isRuleEngineEnabled') ?? false;
    }

    /**
     * Retrieves the integration details for the current configuration.
     * @return array The integration details.
     */
    public static function getIntegrationDetails()
    {
      return self::getSingleOption('integrationDetails');
    }

    /**
     * Retrieves the access token.
     * @return string The access token.
     */
    public static function getAccessToken()
    {
      return self::getSingleOption('accessToken');
    }

    /**
     * Retrieves whether to use the big text on the check-out page.
     * @return bool Flag reflecting whether to use the extended version on the checkout.
     */
    public static function isBigCheckoutTextEnabled(): bool
    {
      return self::getSingleOption('useBigCheckoutText') ?? true;
    }

    /**
     * Retrieves whether to use dark adjusted check-out content.
     * @return bool Flag reflecting whether to adjust for dark content.
     */
    public static function getUseDark(): bool
    {
      return self::getSingleOption('useDark') ?? false;
    }

    public static function getCartUseDarkLogo(): bool
    {
      return self::getSingleOption('cartUseDarkLogo') ?? self::getUseDark();
    }

    public static function setCartUseDarkLogo(bool $value)
    {
      self::pushOption('cartUseDarkLogo', $value);
    }

    public static function getCheckoutUseDarkLogo(): bool
    {
      return self::getSingleOption('checkoutUseDarkLogo') ?? self::getUseDark();
    }

    public static function setCheckoutUseDarkLogo(bool $value)
    {
      self::pushOption('checkoutUseDarkLogo', $value);
    }

    public static function getCartTextColor(): string
    {
      return self::getSingleOption('cartTextColor') ?? '#555555';
    }

    public static function setCartTextColor(string $value)
    {
      self::pushOption('cartTextColor', $value);
    }

    public static function getCheckoutTextColor(): string
    {
      return self::getSingleOption('checkoutTextColor') ?? '#555555';
    }

    public static function setCheckoutTextColor(string $value)
    {
      self::pushOption('checkoutTextColor', $value);
    }

    /**
     * Gets whether to enable track & trace links in order confirmation emails.
     * @return bool Flag whether to enable track & trace links.
     */
    public static function getUseTrackTraceLinks(): bool
    {
      return self::getSingleOption('useTrackTraceLinks') ?? false;
    }

    /**
     * Gets whether to enable track & trace actions in the my account page.
     * @return bool Flag whether to enable track & trace account actions.
     */
    public static function getUseAccountActions(): bool
    {
      return self::getSingleOption('useTrackTraceActions') ?? false;
    }

    /**
     * Gets whether to enable all orders are for trunkrs on customer checkout.
     * @return bool Flag whether to enable all orders are for trunkrs.
     */
    public static function getUseAllOrdersAreTrunkrsActions(): bool
    {
      return self::getSingleOption('useAllOrdersAreTrunkrs') ?? false;
    }

    /**
     * Gets whether to announce shipments with the WooCommerce order number as
     * reference (visible in the Trunkrs portal) instead of the order key.
     * @return bool Flag whether to use the order number as shipment reference.
     */
    public static function isOrderNumberReferenceEnabled(): bool
    {
      return self::getSingleOption('useOrderNumberReference') ?? false;
    }

    /**
     * Retrieves the order rule set in string form.
     * @return string|null The order set serialized into a string.
     */
    public static function getOrderRuleSet()
    {
      return self::getSingleOption('orderRules') ?? '';
    }

    /**
     * Gets whether to use the Subscription plugin renewals as shipment announcements.
     * @return bool Flag whether to enable subscription renewal shipments.
     */
    public static function getUseSubscriptionRenewals(): bool
    {
      return self::getSingleOption('useSubRenewals') ?? false;
    }

    /**
     * Sets the flag whether the plugin has been configured.
     * @param $isConfigured bool Flag showing whether the plugin was configured.
     */
    public static function setConfigured(bool $isConfigured)
    {
      self::pushOption('isConfigured', $isConfigured);
    }

    /**
     * Saves whether the rules engine is enabled.
     * @param bool $enabled Sets whether the order rule engine is enabled.
     */
    public static function setIsRuleEngineEnabled(bool $enabled)
    {
      self::pushOption('isRuleEngineEnabled', $enabled);
    }

    /**
     * Saves the order rule set.
     * @param string $orderRuleSet The order rule set.
     */
    public static function setRules(string $orderRuleSet)
    {
      self::pushOption('orderRules', $orderRuleSet);
    }

    /**
     * Saves the integrations details into the store.
     * @param array $details The integration details.
     */
    public static function setIntegrationDetails(array $details)
    {
      self::pushOption('integrationDetails', $details);
    }

    /**
     * Saves the access token into the store.
     * @param string $accessToken The access token.
     */
    public static function setAccessToken(string $accessToken)
    {
      self::pushOption('accessToken', $accessToken);
    }

    /**
     * Sets whether to use a dark adjusted logo on check-out
     * @param bool $isEnabled The flag whether to use dark adjusted content
     */
    public static function setIsBigCheckoutTextEnabled(bool $isEnabled)
    {
      self::pushOption('useBigCheckoutText', $isEnabled);
    }

    /**
     * Sets whether to use the extended shipping method text on check-out
     * @param bool $isUseDark The flag whether to use extended checkout text
     */
    public static function setUseDark(bool $isUseDark)
    {
      self::pushOption('useDark', $isUseDark);
    }

    /**
     * Sets whether to enable track & trace links in order confirmation emails.
     * @param bool $isUseEmailLink
     */
    public static function setUseEmailLink(bool $isUseEmailLink)
    {
      self::pushOption('useTrackTraceLinks', $isUseEmailLink);
    }

    /**
     * Sets whether to enable track & trace actions in the my account area.
     * @param bool $isUseAccountAction
     */
    public static function setUseAccountActions(bool $isUseAccountAction)
    {
      self::pushOption('useTrackTraceActions', $isUseAccountAction);
    }

    /**
     * Sets whether to announce shipments with the WooCommerce order number as
     * reference instead of the order key.
     * @param bool $isEnabled
     */
    public static function setOrderNumberReferenceEnabled(bool $isEnabled)
    {
      self::pushOption('useOrderNumberReference', $isEnabled);
    }

    /**
     * Sets whether to enable all orders are for trunkrs on customer checkout.
     * @param bool $useAllOrdersAreTrunkrs
     */
    public static function setUseAllOrdersAreTrunkrs(bool $useAllOrdersAreTrunkrs)
    {
      self::pushOption('useAllOrdersAreTrunkrs', $useAllOrdersAreTrunkrs);
    }

    /**
     * Sets whether to use subscription renewals to announce new shipments.
     * @param bool $useSubRenewals
     * @return void
     */
    public static function setUseSubscriptionRenewals(bool $useSubRenewals)
    {
      self::pushOption('useSubRenewals', $useSubRenewals);
    }

    /**
     * Whether the native Trunkrs date picker is shown in the checkout.
     * When false the merchant is expected to provide a delivery date via their
     * own plugin or the `trunkrs_delivery_date` filter.
     * @return bool Defaults to true.
     */
    public static function isNativeDatepickerEnabled(): bool
    {
      return self::getSingleOption('isNativeDatepickerEnabled') ?? false;
    }

    /**
     * Sets whether the native date picker is enabled.
     * @param bool $enabled
     */
    public static function setNativeDatepickerEnabled(bool $enabled)
    {
      self::pushOption('isNativeDatepickerEnabled', $enabled);
    }

    /**
     * Whether the Trunkrs shipping option is shown in the cart (in addition to checkout).
     * When false, the method is only calculated and displayed during checkout.
     * Defaults to true for backward compatibility.
     * @return bool
     */
    public static function isShowInCart(): bool
    {
      $value = self::getSingleOption('showInCart');
      return $value === null ? true : (bool) $value;
    }

    /**
     * Sets whether the Trunkrs shipping option is shown in the cart.
     * @param bool $value
     */
    public static function setShowInCart(bool $value): void
    {
      self::pushOption('showInCart', $value);
    }

    /**
     * Whether coupon discounts are subtracted from the order value that is
     * compared with the portal's pricing brackets (e.g. free shipping from 50).
     * The value always includes VAT. Defaults to true, like WooCommerce's own
     * free shipping minimum.
     * @return bool
     */
    public static function isOrderValueAfterDiscount(): bool
    {
      $value = self::getSingleOption('orderValueAfterDiscount');
      return $value === null ? true : (bool) $value;
    }

    /**
     * @param bool $value
     */
    public static function setOrderValueAfterDiscount(bool $value): void
    {
      self::pushOption('orderValueAfterDiscount', $value);
    }

    /**
     * Whether the shipping prices configured in the portal include VAT. When
     * on, the shopper pays exactly the portal price and the VAT is taken out
     * of it; when off (default, unchanged behaviour), WooCommerce adds VAT on
     * top of the portal price.
     * @return bool
     */
    public static function isPortalPriceInclVat(): bool
    {
      return (bool) (self::getSingleOption('portalPriceInclVat') ?? false);
    }

    /**
     * @param bool $value
     */
    public static function setPortalPriceInclVat(bool $value): void
    {
      self::pushOption('portalPriceInclVat', $value);
    }

    /**
     * Whether Trunkrs is automatically pre-selected as the chosen shipping
     * method when its rates (re)appear at checkout. The customer can still
     * pick another method afterwards. Defaults to false.
     * @return bool
     */
    public static function isAutoSelectEnabled(): bool
    {
      return (bool) self::getSingleOption('autoSelectTrunkrs');
    }

    /**
     * Sets whether Trunkrs is automatically pre-selected at checkout.
     * @param bool $value
     */
    public static function setAutoSelectEnabled(bool $value): void
    {
      self::pushOption('autoSelectTrunkrs', $value);
    }

    /**
     * Gets the stored webhook secret token used to validate incoming Trunkrs events.
     * @return string|null
     */
    public static function getWebhookSecret(): ?string
    {
      return self::getSingleOption('webhookSecret');
    }

    /**
     * Saves the webhook secret token.
     * @param string $secret
     */
    public static function setWebhookSecret(string $secret)
    {
      self::pushOption('webhookSecret', $secret);
    }

    /**
     * Generates and stores a fresh webhook secret, returning it. Called on
     * every connect and on upgrade, so a secret that leaked from an earlier
     * connection no longer validates inbound webhook calls.
     */
    public static function rotateWebhookSecret(): string
    {
      $secret = bin2hex(random_bytes(32));
      self::pushOption('webhookSecret', $secret);
      return $secret;
    }

    /**
     * Removes the webhook secret (on disconnect).
     */
    public static function clearWebhookSecret(): void
    {
      self::pushOption('webhookSecret', '');
    }

    /**
     * Returns the callback token used for portal callback authentication.
     * Generates and stores one if it doesn't exist yet.
     * @return string
     */
    public static function getOrCreateCallbackToken(): string
    {
      $token = self::getSingleOption('callbackToken');
      if (empty($token)) {
        $token = bin2hex(random_bytes(32));
        self::pushOption('callbackToken', $token);
      }
      return $token;
    }

    /**
     * Generates and stores a fresh callback token, returning it. Called on
     * connect so the portal always stores a current token (sent in the connect
     * request) and a token that leaked from an earlier connection stops working.
     */
    public static function rotateCallbackToken(): string
    {
      $token = bin2hex(random_bytes(32));
      self::pushOption('callbackToken', $token);
      return $token;
    }

    /**
     * Stores a specific callback token (used on connect, after the portal has
     * accepted the registration carrying it).
     */
    public static function setCallbackToken(string $token): void
    {
      self::pushOption('callbackToken', $token);
    }

    /**
     * Removes the callback token (on disconnect).
     */
    public static function clearCallbackToken(): void
    {
      self::pushOption('callbackToken', '');
    }

    /**
     * Returns the full URL for the WordPress REST webhook receiver endpoint.
     * @return string
     */
    public static function getWebhookReceiverUrl(): string
    {
      return rest_url('trunkrs/v1/webhook');
    }

    /**
     * Gets the shop-wide default service level for Trunkrs shipments.
     * One of: SAME_DAY, SAME_DAY_FOOD, SAME_DAY_FROZEN_FOOD
     * @return string
     */
    public static function getDefaultServiceLevel(): string
    {
      return self::getSingleOption('defaultServiceLevel') ?? 'SAME_DAY';
    }

    /**
     * Sets the shop-wide default service level.
     * @param string $serviceLevel
     */
    public static function setDefaultServiceLevel(string $serviceLevel)
    {
      self::pushOption('defaultServiceLevel', $serviceLevel);
    }

    // ── Feature codes ────────────────────────────────────────────────────────

    public static function isRequireProofOfDelivery(): bool
    {
      return self::getSingleOption('requireProofOfDelivery') ?? false;
    }

    public static function setRequireProofOfDelivery(bool $value)
    {
      self::pushOption('requireProofOfDelivery', $value);
    }

    public static function isRequireAgeCheck(): bool
    {
      return self::getSingleOption('requireAgeCheck') ?? false;
    }

    public static function setRequireAgeCheck(bool $value): void
    {
      self::pushOption('requireAgeCheck', $value);
    }

    public static function getAgeCheckCategoryIds(): array
    {
      $raw = self::getSingleOption('ageCheckCategoryIds');
      if (empty($raw) || !is_array($raw)) {
        return [];
      }
      return array_values(array_filter(array_map('intval', $raw)));
    }

    public static function setAgeCheckCategoryIds(array $ids): void
    {
      $clean = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));
      self::pushOption('ageCheckCategoryIds', $clean);
    }

    public static function getPodCategoryIds(): array
    {
      $raw = self::getSingleOption('podCategoryIds');
      if (empty($raw) || !is_array($raw)) {
        return [];
      }
      return array_values(array_filter(array_map('intval', $raw)));
    }

    public static function setPodCategoryIds(array $ids): void
    {
      $clean = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));
      self::pushOption('podCategoryIds', $clean);
    }

    public static function getSmsCategoryIds(): array
    {
      $raw = self::getSingleOption('smsCategoryIds');
      if (empty($raw) || !is_array($raw)) {
        return [];
      }
      return array_values(array_filter(array_map('intval', $raw)));
    }

    public static function setSmsCategoryIds(array $ids): void
    {
      $clean = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));
      self::pushOption('smsCategoryIds', $clean);
    }

    public static function isUsesSmsFeature(): bool
    {
      return self::getSingleOption('usesSmsFeature') ?? false;
    }

    public static function setUsesSmsFeature(bool $value)
    {
      self::pushOption('usesSmsFeature', $value);
    }

    /**
     * Max delivery attempts for frozen food shipments (1–3, default 3).
     * Only sent when service level is SAME_DAY_FROZEN_FOOD.
     */
    public static function getMaxDeliveryAttempts(): int
    {
      return (int) (self::getSingleOption('maxDeliveryAttempts') ?? 3);
    }

    public static function setMaxDeliveryAttempts(int $value)
    {
      self::pushOption('maxDeliveryAttempts', max(1, min(3, $value)));
    }

    /**
     * Max time outside freezer in hours for frozen food shipments (10–30, default 15).
     * Only sent when service level is SAME_DAY_FROZEN_FOOD.
     */
    public static function getMaxTimeOutsideFreezer(): int
    {
      return (int) (self::getSingleOption('maxTimeOutsideFreezer') ?? 15);
    }

    public static function setMaxTimeOutsideFreezer(int $value)
    {
      self::pushOption('maxTimeOutsideFreezer', max(10, min(30, $value)));
    }

    /**
     * Gets the registered webhook IDs per event type.
     * Returns an array keyed by event name, e.g. ['onStateUpdate' => 12, 'onCancellation' => 34]
     * @return array
     */
    public static function getWebhookIds(): array
    {
      return self::getSingleOption('webhookIds') ?? [];
    }

    /**
     * Saves the registered webhook IDs per event type.
     * @param array $ids
     */
    public static function setWebhookIds(array $ids)
    {
      self::pushOption('webhookIds', $ids);
    }

    /**
     * Gets the merchant-defined cut-off time override (HH:MM, Amsterdam time).
     * When set, this overrides the Trunkrs API cut-off time shown to customers
     * and is used to expire today's timeslot on the checkout page.
     * Empty string means: use the cut-off time provided by the API.
     * @return string 'HH:MM' or ''
     */
    public static function getCutoffTimeOverride(): string
    {
      return self::getSingleOption('cutoffTimeOverride') ?? '';
    }

    /**
     * Saves the cut-off time override.
     * @param string $time 'HH:MM' or '' to disable the override.
     */
    public static function setCutoffTimeOverride(string $time)
    {
      self::pushOption('cutoffTimeOverride', $time);
    }

    /**
     * Gets the maximum number of days ahead that timeslots are shown (0 = unlimited).
     * @return int
     */
    public static function getMaxDaysAhead(): int
    {
      return (int)(self::getSingleOption('maxDaysAhead') ?? 0);
    }

    /**
     * Sets the maximum number of days ahead for timeslot display.
     * @param int $days 0 = unlimited, > 0 = hide timeslots beyond today + days.
     */
    public static function setMaxDaysAhead(int $days)
    {
      self::pushOption('maxDaysAhead', max(0, $days));
    }

    /**
     * Gets the custom checkout text shown next to the Trunkrs delivery option.
     * Supports {{cutOffTime}} placeholder. Empty string means use the default description.
     * @return string
     */
    public static function getCheckoutText(): string
    {
      return self::getSingleOption('checkoutText') ?? '';
    }

    /**
     * Sets the custom checkout text.
     * @param string $text
     */
    public static function setCheckoutText(string $text): void
    {
      self::pushOption('checkoutText', $text);
    }

    /**
     * Gets the merchant's portal plan name (e.g. 'SameDay', 'NextDay').
     * Populated during registration from GET /organizations.
     * Empty string if not yet fetched.
     * @return string
     */
    public static function getMerchantPlan(): string
    {
      return self::getSingleOption('merchantPlan') ?? '';
    }

    /**
     * Saves the merchant's portal plan name.
     * @param string $plan
     */
    public static function setMerchantPlan(string $plan): void
    {
      self::pushOption('merchantPlan', $plan);
    }

    /**
     * Whether the connected organization is a root organization.
     * Sub-organizations cannot change their service level in the portal.
     * Defaults to true so existing installs keep the "manage" link.
     * @return bool
     */
    public static function getIsRootOrganization(): bool
    {
      return (bool) (self::getSingleOption('isRootOrganization') ?? true);
    }

    /**
     * Saves whether the connected organization is a root organization.
     * @param bool $value
     */
    public static function setIsRootOrganization(bool $value): void
    {
      self::pushOption('isRootOrganization', $value);
    }

    /**
     * Gets the merchant-configured Trunkrs state → WooCommerce order status mapping.
     *
     * Keys are Trunkrs V2 ShipmentState codes (e.g. 'SHIPMENT_DELIVERED').
     * Values are WooCommerce order status slugs (e.g. 'completed'), or 'none'
     * to explicitly disable the default action for that state code.
     * Keys absent from the map mean "use the built-in default".
     *
     * @return array<string,string>
     */
    public static function getStatusMapping(): array
    {
      $raw = self::getSingleOption('statusMapping');
      if (empty($raw) || !is_array($raw)) {
        return [];
      }
      return $raw;
    }

    /**
     * Gets the category → service level mapping rules.
     * Each entry: ['categoryId' => int, 'serviceLevel' => string]
     * @return array
     */
    public static function getCategoryServiceLevels(): array
    {
      $raw = self::getSingleOption('categoryServiceLevels');
      if (empty($raw) || !is_array($raw)) {
        return [];
      }
      return $raw;
    }

    /**
     * Saves the category → service level mapping rules.
     * @param array $rules
     */
    public static function setCategoryServiceLevels(array $rules): void
    {
      $allowed = ['SAME_DAY', 'SAME_DAY_FOOD', 'SAME_DAY_FROZEN_FOOD'];
      $clean = [];
      foreach ($rules as $rule) {
        $categoryId   = (int) ($rule['categoryId'] ?? 0);
        $serviceLevel = sanitize_text_field($rule['serviceLevel'] ?? '');
        if ($categoryId > 0 && in_array($serviceLevel, $allowed, true)) {
          $clean[] = ['categoryId' => $categoryId, 'serviceLevel' => $serviceLevel];
        }
      }
      self::pushOption('categoryServiceLevels', $clean);
    }

    /**
     * Gets the minimum order total (in shop currency) that triggers SMS notification.
     * 0 means disabled.
     * @return float
     */
    public static function getSmsMinOrderTotal(): float
    {
      return (float) (self::getSingleOption('smsMinOrderTotal') ?? 0);
    }

    /**
     * Saves the minimum order total threshold for SMS notification.
     * @param float $value
     */
    public static function setSmsMinOrderTotal(float $value): void
    {
      self::pushOption('smsMinOrderTotal', max(0.0, $value));
    }

    /**
     * Gets the minimum order total (in shop currency) that triggers proof of delivery.
     * 0 means disabled.
     * @return float
     */
    public static function getPodMinOrderTotal(): float
    {
      return (float) (self::getSingleOption('podMinOrderTotal') ?? 0);
    }

    /**
     * Saves the minimum order total threshold for proof of delivery.
     * @param float $value
     */
    public static function setPodMinOrderTotal(float $value): void
    {
      self::pushOption('podMinOrderTotal', max(0.0, $value));
    }

    /**
     * Gets the merchant-configured day schedule.
     * Keys are ISO weekday numbers as strings ('1'=Monday … '7'=Sunday).
     * Values are ['orderDay' => string, 'cutoffTime' => 'HH:MM', 'deliveryDay' => string].
     * Missing keys mean: use the default portal-derived text for that day.
     * @return array<string, array{orderDay: string, cutoffTime: string, deliveryDay: string}>
     */
    public static function getDaySchedule(): array
    {
      $raw = self::getSingleOption('daySchedule');
      if (empty($raw) || !is_array($raw)) {
        return [];
      }
      return $raw;
    }

    /**
     * Saves the day schedule. Only entries with a non-empty cutoffTime are kept.
     * @param array $schedule Raw POST data keyed by ISO weekday string.
     */
    public static function setDaySchedule(array $schedule): void
    {
      $valid = ['1', '2', '3', '4', '5', '6', '7'];
      $clean = [];
      foreach ($schedule as $day => $entry) {
        $day = (string) $day;
        if (!in_array($day, $valid, true) || !is_array($entry)) {
          continue;
        }
        $cutoffTime  = sanitize_text_field($entry['cutoffTime']  ?? '');
        $orderDay    = sanitize_text_field($entry['orderDay']    ?? '');
        $deliveryDay = sanitize_text_field($entry['deliveryDay'] ?? '');
        if (!empty($cutoffTime)) {
          $clean[$day] = [
            'orderDay'    => $orderDay,
            'cutoffTime'  => $cutoffTime,
            'deliveryDay' => $deliveryDay,
          ];
        }
      }
      self::pushOption('daySchedule', $clean);
    }

    /**
     * Saves the Trunkrs state → WooCommerce order status mapping.
     * @param array<string,string> $mapping
     */
    public static function setStatusMapping(array $mapping): void
    {
      // Sanitise: only keep entries whose values are valid WC statuses or 'none'.
      $allowed = ['pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed', 'none', ''];
      $clean = [];
      foreach ($mapping as $code => $status) {
        $code   = sanitize_text_field($code);
        $status = sanitize_text_field($status);
        if (!empty($code) && in_array($status, $allowed, true)) {
          $clean[$code] = $status;
        }
      }
      self::pushOption('statusMapping', $clean);
    }

  }


}
