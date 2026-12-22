<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_AdminPage')) {
  class TRUNKRS_WC_AdminPage
  {
    const ADMIN_MENU_SLUG = 'trunkrs-wc-settings';

    public function __construct()
    {
      add_action('admin_menu', [$this, 'addMenuPage']);
    }

    public function addMenuPage()
    {
      add_submenu_page(
        "woocommerce",
        __("Trunkrs", 'trunkrs-same-day-delivery-v2'),
        __("Trunkrs", 'trunkrs-same-day-delivery-v2'),
        "manage_options",
        self::ADMIN_MENU_SLUG,
        [$this, 'renderAdminPageHtml']
      );
    }

    public function renderAdminPageHtml()
    {
      ?>
        <div id="<?php echo esc_attr(self::ADMIN_MENU_SLUG) ?>"></div>
        <div id="portal-root"></div>
      <?php
    }

    /**
     * Returns product categories ordered as a tree, with child names indented
     * under their parent. Category rules apply to subcategories too (a product
     * in "Alcohol > Wine" matches a rule on "Alcohol"), so the settings
     * dropdowns show the hierarchy to make that relationship visible.
     *
     * @return array<int, array{id:int, name:string}>
     */
    private static function buildCategoryTree(): array
    {
      $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
      if (empty($terms) || is_wp_error($terms)) {
        return [];
      }

      // Group term ids by parent so the tree can be walked depth-first.
      $childrenByParent = [];
      foreach ($terms as $term) {
        $childrenByParent[(int) $term->parent][] = $term;
      }

      $ordered = [];
      // Two non-breaking spaces per depth keep the indentation in a <select>.
      $indentUnit = "\xc2\xa0\xc2\xa0";

      $walk = function (int $parentId, int $depth) use (&$walk, &$ordered, $childrenByParent, $indentUnit): void {
        foreach ($childrenByParent[$parentId] ?? [] as $term) {
          $ordered[] = [
            'id'   => (int) $term->term_id,
            'name' => str_repeat($indentUnit, $depth) . $term->name,
          ];
          $walk((int) $term->term_id, $depth + 1);
        }
      };
      $walk(0, 0);

      return $ordered;
    }

    /**
     * Initial state for the settings app, printed as window.trunkrsAdminConfig
     * by TRUNKRS_WC_AssetLoader.
     */
    public static function getInitialConfig(): array
    {
      global $wp_version;
      $theme = wp_get_theme();

      // The admin app builds a "Manage" link from portalFrontendUrl. Drop a
      // stored value that is not an allowed Trunkrs host, so a stale or planted
      // URL from an older build cannot render as a link to another site.
      $details = TRUNKRS_WC_Settings::getIntegrationDetails();
      if (
        is_array($details)
        && !empty($details['portalFrontendUrl'])
        && !TRUNKRS_WC_Api::isAllowedPortalUrl($details['portalFrontendUrl'])
      ) {
        $details['portalFrontendUrl'] = '';
      }

      return [
        'isConfigured' => TRUNKRS_WC_Settings::isConfigured(),
        'isBigTextEnabled' => TRUNKRS_WC_Settings::isBigCheckoutTextEnabled(),
        'isDarkLogo' => TRUNKRS_WC_Settings::getUseDark(),
        'cartUseDarkLogo' => TRUNKRS_WC_Settings::getCartUseDarkLogo(),
        'checkoutUseDarkLogo' => TRUNKRS_WC_Settings::getCheckoutUseDarkLogo(),
        'cartTextColor' => TRUNKRS_WC_Settings::getCartTextColor(),
        'checkoutTextColor' => TRUNKRS_WC_Settings::getCheckoutTextColor(),
        'isEmailLinksEnabled' => TRUNKRS_WC_Settings::getUseTrackTraceLinks(),
        'isAccountTrackTraceEnabled' => TRUNKRS_WC_Settings::getUseAccountActions(),
        'isAllOrdersAreTrunkrsEnabled' => TRUNKRS_WC_Settings::getUseAllOrdersAreTrunkrsActions(),
        'isOrderRulesEnabled' => TRUNKRS_WC_Settings::isRuleEngineEnabled(),
        'isSubRenewalsEnabled' => TRUNKRS_WC_Settings::getUseSubscriptionRenewals(),
        'isOrderNumberReferenceEnabled' => TRUNKRS_WC_Settings::isOrderNumberReferenceEnabled(),
        'isNativeDatepickerEnabled' => TRUNKRS_WC_Settings::isNativeDatepickerEnabled(),
        'showInCart' => TRUNKRS_WC_Settings::isShowInCart(),
        'orderValueAfterDiscount' => TRUNKRS_WC_Settings::isOrderValueAfterDiscount(),
        'portalPriceInclVat' => TRUNKRS_WC_Settings::isPortalPriceInclVat(),
        'autoSelectTrunkrs' => TRUNKRS_WC_Settings::isAutoSelectEnabled(),
        'timeslotsUrl' => rest_url('trunkrs/v1/timeslots'),
        'webhookIds' => TRUNKRS_WC_Settings::getWebhookIds(),
        'webhookUrl' => TRUNKRS_WC_Settings::getWebhookReceiverUrl(),
        'defaultServiceLevel' => TRUNKRS_WC_Settings::getDefaultServiceLevel(),
        'requireProofOfDelivery' => TRUNKRS_WC_Settings::isRequireProofOfDelivery(),
        'requireAgeCheck'       => TRUNKRS_WC_Settings::isRequireAgeCheck(),
        'ageCheckCategoryIds'   => TRUNKRS_WC_Settings::getAgeCheckCategoryIds(),
        'usesSmsFeature' => TRUNKRS_WC_Settings::isUsesSmsFeature(),
        'maxDeliveryAttempts' => TRUNKRS_WC_Settings::getMaxDeliveryAttempts(),
        'maxTimeOutsideFreezer' => TRUNKRS_WC_Settings::getMaxTimeOutsideFreezer(),
        'cutoffTimeOverride' => TRUNKRS_WC_Settings::getCutoffTimeOverride(),
        'maxDaysAhead' => TRUNKRS_WC_Settings::getMaxDaysAhead(),
        'checkoutText' => TRUNKRS_WC_Settings::getCheckoutText(),
        'daySchedule' => TRUNKRS_WC_Settings::getDaySchedule(),
        'merchantPlan' => TRUNKRS_WC_Settings::getMerchantPlan(),
        'isRootOrganization' => TRUNKRS_WC_Settings::getIsRootOrganization(),
        'statusMapping' => TRUNKRS_WC_Settings::getStatusMapping(),
        'categoryServiceLevels' => TRUNKRS_WC_Settings::getCategoryServiceLevels(),
        'podMinOrderTotal'  => TRUNKRS_WC_Settings::getPodMinOrderTotal(),
        'podCategoryIds'    => TRUNKRS_WC_Settings::getPodCategoryIds(),
        'smsMinOrderTotal'  => TRUNKRS_WC_Settings::getSmsMinOrderTotal(),
        'smsCategoryIds'    => TRUNKRS_WC_Settings::getSmsCategoryIds(),
        'wcCategories' => self::buildCategoryTree(),
        'locale' => get_locale(),
        'nonce' => wp_create_nonce('trunkrs-wc-settings'),
        'orderRules' => TRUNKRS_WC_Settings::getOrderRuleSet(),
        'details' => $details,
        'metaBag' => [
          'php_version' => phpversion(),
          'php_extensions' => get_loaded_extensions(),
          'wp_version' => $wp_version,
          'wc_version' => WC_VERSION,
          'theme_name' => $theme->get('Name'),
          'theme_version' => $theme->get('Version'),
        ]
      ];
    }
  }
}

new TRUNKRS_WC_AdminPage();

