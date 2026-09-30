<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_Notices')) {
  class TRUNKRS_WC_Notices
  {
    public function __construct()
    {
      add_action('current_screen', [$this, 'checkNotices']);
    }

    /**
     * Setup notices only appear where a store manager expects them: the dashboard,
     * the plugins list and the WooCommerce settings and order screens.
     */
    private const NOTICE_SCREENS = [
      'dashboard',
      'plugins',
      'woocommerce_page_wc-settings',
      'woocommerce_page_wc-orders',
      'edit-shop_order',
    ];

    public function checkNotices()
    {
      $screen = get_current_screen();
      if (!$screen || !in_array($screen->id, self::NOTICE_SCREENS, true) || !current_user_can('manage_woocommerce')) {
        return;
      }

      if (!TRUNKRS_WC_Settings::isConfigured()) {
        add_action('admin_notices', [$this, 'renderNotConfiguredNotice']);
      }

      // Existing installs connected before portalBaseUrl was saved need to reconnect.
      $details       = TRUNKRS_WC_Settings::getIntegrationDetails();
      $portalBaseUrl = is_array($details) ? ($details['portalBaseUrl'] ?? '') : '';
      $needsReconnect = TRUNKRS_WC_Settings::isConfigured() && empty($portalBaseUrl);
      if ($needsReconnect) {
        add_action('admin_notices', [$this, 'renderReconnectNotice']);
      }
    }

    public function renderReconnectNotice()
    {
      $logoUrl = TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-indigo.svg');
      ?>
      <div class="notice notice-warning trwc-error indigo">
        <span class="trwc-header">
          <img alt="Trunkrs Logo" src="<?php echo esc_url($logoUrl) ?>"/>
          <h2>Trunkrs</h2>
        </span>
        <span class="trwc-content">
          <p>
            <?php esc_html_e('Trunkrs needs to be reconnected to finish the upgrade.', 'trunkrs-same-day-delivery-v2') ?>
            <br/>
            <?php
            echo wp_kses_post(sprintf(
              /* translators: %s: link to the Trunkrs settings page */
              esc_html__('Go to the %s and connect Trunkrs again.', 'trunkrs-same-day-delivery-v2'),
              sprintf(
              '<a href="%s">%s</a>',
              esc_url(admin_url('admin.php?page=trunkrs-wc-settings')),
              esc_html__('settings page', 'trunkrs-same-day-delivery-v2')
            )
            ));
            ?>
          </p>
        </span>
      </div>
      <?php
    }

    public function renderNotConfiguredNotice()
    {
      $logoUrl = TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-indigo.svg');

      ?>
      <div class="notice notice-warning trwc-error indigo">
        <span class="trwc-header">
          <img alt="Trunkrs Logo" src="<?php echo esc_url($logoUrl) ?>"/>
          <h2>Trunkrs</h2>
        </span>
        <span class="trwc-content">
          <p>
            <?php esc_html_e('Thank you for installing Trunkrs Same-Day Delivery. The plugin is not ready to use yet.', 'trunkrs-same-day-delivery-v2') ?>
            <br/>
            <?php
            echo wp_kses_post(sprintf(
              /* translators: %s: link to the Trunkrs settings page */
              esc_html__('Go to the %s to finish the setup.', 'trunkrs-same-day-delivery-v2'),
              sprintf(
              '<a href="%s">%s</a>',
              esc_url(admin_url('admin.php?page=trunkrs-wc-settings')),
              esc_html__('settings page', 'trunkrs-same-day-delivery-v2')
            )
            ));
            ?>
          </p>
        </span>
      </div>
      <?php
    }
  }
}

new TRUNKRS_WC_Notices();
