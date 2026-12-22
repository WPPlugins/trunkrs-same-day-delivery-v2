<?php

/**
 * Plugin Name: Trunkrs Same-Day Delivery v2
 * Description: Add excellent consumer focused shipping to your WooCommerce store.
 * Author: Trunkrs
 * Author URI: https://trunkrs.nl
 * Version: 2.0.4
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 9.0
 * WC tested up to: 11.1
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: trunkrs-same-day-delivery-v2
 *
 * @wordpress-plugin
 */

if (!defined('ABSPATH')) {
  exit;
}

/*
 * v1 ("Trunkrs for WooCommerce") and pre-release v2 builds declare the same
 * classes and global functions. Loading both is a fatal error, so this plugin
 * stays dormant while any other copy is active. WordPress loads this plugin
 * first (alphabetical order), so the check must run before anything is declared.
 */
if (!function_exists('trunkrs_wc2_conflicting_plugins')) {
  function trunkrs_wc2_conflicting_plugins(): array
  {
    $self = plugin_basename(__FILE__);
    $active = (array) get_option('active_plugins', []);
    if (is_multisite()) {
      $active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', [])));
    }

    return array_values(array_filter(array_unique($active), function ($plugin) use ($self) {
      // file_exists: active_plugins can hold stale entries for removed plugins.
      return $plugin !== $self
        && basename($plugin) === 'trunkrs-woocommerce.php'
        && file_exists(WP_PLUGIN_DIR . '/' . $plugin);
    }));
  }
}

if (!empty(trunkrs_wc2_conflicting_plugins())) {
  $trunkrsWc2Notice = function () {
    if (!current_user_can('activate_plugins')) {
      return;
    }
    echo '<div class="notice notice-error"><p>'
      . esc_html__('Trunkrs Same-Day Delivery v2 is paused because the previous Trunkrs for WooCommerce plugin is still active. Deactivate the old plugin to start using v2.', 'trunkrs-same-day-delivery-v2')
      . '</p></div>';
  };
  add_action('admin_notices', $trunkrsWc2Notice);
  add_action('network_admin_notices', $trunkrsWc2Notice);
  return;
}

// While v2 runs, block activating the old plugin: it would redeclare our classes.
$trunkrsWc2BlockOldActivation = function (array $actions, string $pluginFile) {
  if (basename($pluginFile) === 'trunkrs-woocommerce.php' && isset($actions['activate'])) {
    $actions['activate'] = '<span>'
      . esc_html__('Deactivate Trunkrs Same-Day Delivery v2 first', 'trunkrs-same-day-delivery-v2')
      . '</span>';
  }
  return $actions;
};
add_filter('plugin_action_links', $trunkrsWc2BlockOldActivation, 10, 2);
add_filter('network_admin_plugin_action_links', $trunkrsWc2BlockOldActivation, 10, 2);

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function (array $actions) {
  $settings = sprintf(
    '<a href="%s">%s</a>',
    esc_url(admin_url('admin.php?page=trunkrs-wc-settings')),
    esc_html__('Settings', 'trunkrs-same-day-delivery-v2')
  );
  return array_merge(['settings' => $settings], $actions);
});

require_once __DIR__ . '/vendor/autoload.php';

if (!class_exists('TRUNKRS_WC_Bootstrapper')) {
  class TRUNKRS_WC_Bootstrapper
  {
    private const MIN_PHP_VERSION = '8.1';
    /**
     * Technical identifier shared with v1: shipping method id, order meta key
     * and asset handles. Kept stable so zones and order history carry over.
     * Not the text domain; translation calls use the literal slug below.
     */
    public const DOMAIN = 'trunkrs-for-woocommerce';
    public const TEXT_DOMAIN = 'trunkrs-same-day-delivery-v2';

    /**
     * @var string The semver version of the plugin.
     */
    public $version = '2.0.4';

    /**
     * @var TRUNKRS_WC_Bootstrapper The shared plugin instance.
     */
    private static $_instance;

    /**
     * @var string The plugin base name
     */
    public $pluginBasename;

    /**
     * @var string The plugin path
     */
    public $pluginPath;

    /**
     * @var string The plugin URL
     */
    public $pluginUrl;

    /**
     * @return TRUNKRS_WC_Bootstrapper
     */
    public static function instance()
    {
      if (is_null(self::$_instance)) {
        self::$_instance = new self();
      }

      return self::$_instance;
    }

    public function __construct()
    {
      if (!defined('TRUNKRS_WC_VERSION')) {
        define('TRUNKRS_WC_VERSION', $this->version);
      }

      $this->pluginBasename = plugin_basename(__FILE__);
      $this->pluginPath = rtrim(plugin_dir_path(__FILE__), '/\\');
      $this->pluginUrl = rtrim(plugins_url('/', __FILE__), '/\\');


      add_action('before_woocommerce_init', [$this, 'declareHposCompatibility']);
      add_action('init', [$this, 'loadMain']);
      add_action('upgrader_process_complete', [$this, 'loadTables'], 10, 0);
      register_activation_hook(__FILE__, [$this, 'loadTables']);

      // One-time secret rotation for shops updating from an earlier build, so a
      // webhook secret that leaked before this release stops being accepted.
      add_action('admin_init', [$this, 'maybeRotateConnectionSecret']);
    }

    /**
     * Rotates the stored webhook secret of an already-connected shop once, when
     * it updates to this release. Earlier builds kept the same secret across
     * reconnects, so a leaked one stayed valid; rotating it here invalidates it.
     *
     * If webhooks are registered, the secret is only replaced once the portal
     * has been re-registered with the new one, so delivery is never interrupted
     * by a transient portal error (it simply retries, at most hourly). If no
     * webhooks are registered, nothing signs inbound calls, so the local secret
     * is rotated outright.
     */
    public function maybeRotateConnectionSecret(): void
    {
      if (get_option('trunkrs_wc_secret_rotated_204')) {
        return;
      }
      if (!class_exists('TRUNKRS_WC_Settings') || !class_exists('TRUNKRS_WC_Api')) {
        return;
      }
      if (!TRUNKRS_WC_Settings::isConfigured() || empty(TRUNKRS_WC_Settings::getWebhookSecret())) {
        // Nothing connected, or no secret to rotate: mark as done.
        update_option('trunkrs_wc_secret_rotated_204', 1);
        return;
      }

      $events = array_keys(TRUNKRS_WC_Settings::getWebhookIds());

      if (empty($events)) {
        // No registered webhooks push the secret, so rotating locally is safe.
        TRUNKRS_WC_Settings::rotateWebhookSecret();
        update_option('trunkrs_wc_secret_rotated_204', 1);
        return;
      }

      // Throttle re-register attempts to once an hour until one succeeds.
      if (get_transient('trunkrs_wc_secret_rotation_lock')) {
        return;
      }
      set_transient('trunkrs_wc_secret_rotation_lock', 1, HOUR_IN_SECONDS);

      $oldSecret   = (string) (TRUNKRS_WC_Settings::getWebhookSecret() ?? '');
      $newSecret   = bin2hex(random_bytes(32));
      $callbackUrl = TRUNKRS_WC_Settings::getWebhookReceiverUrl();

      // Re-register the shop's existing webhook events onto the new secret. The
      // new secret is stored only once the portal holds it; on failure the portal
      // is rolled back to the old secret, so the two sides never diverge (which
      // would silently drop every inbound webhook) and it simply retries next hour.
      $ids = TRUNKRS_WC_Api::reRegisterWebhooks($callbackUrl, $newSecret, $oldSecret, $events);
      if ($ids !== null) {
        TRUNKRS_WC_Settings::setWebhookSecret($newSecret);
        TRUNKRS_WC_Settings::setWebhookIds($ids);
        update_option('trunkrs_wc_secret_rotated_204', 1);
        delete_transient('trunkrs_wc_secret_rotation_lock');
      }
    }

    public function declareHposCompatibility()
    {
      if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
          'custom_order_tables',
          __FILE__,
          true
        );
      }
    }

    public function notifyWooCommerce()
    {
     ?>
      <div class="error trwc-error">
        <div class="trwc-header">
          <img alt="Trunkrs Logo" src="<?php echo esc_url(TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-indigo.svg')) ?>" />
          <h2>Trunkrs</h2>
        </div>
        <span class="trwc-content">
          <p>
            <?php
            echo wp_kses_post(sprintf(
              /* translators: %s: link to the WooCommerce plugin */
              esc_html__('Trunkrs Same-Day Delivery requires %s to be installed and active.', 'trunkrs-same-day-delivery-v2'),
              '<a href="https://wordpress.org/plugins/woocommerce/">WooCommerce</a>'
            ));
            ?>
          </p>
        </span>
      </div>
      <?php
    }

    public function notifyPHPVersion()
    {
      ?>
      <div class="error trwc-error">
        <span class="trwc-header">
          <img alt="Trunkrs Logo" src="<?php echo esc_url(TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-indigo.svg')) ?>"/>
          <h2>Trunkrs</h2>
        </span>
        <span class="trwc-content">
          <p>
            <?php
            echo esc_html(sprintf(
              /* translators: %s: minimum PHP version */
              __('Trunkrs Same-Day Delivery requires PHP %s or higher.', 'trunkrs-same-day-delivery-v2'),
              self::MIN_PHP_VERSION
            ))
            ?>
          </p>
          <p>
            <a href="https://wordpress.org/support/update-php/">
              <?php esc_html_e('How to update your PHP version', 'trunkrs-same-day-delivery-v2') ?>
            </a>
          </p>
        </span>
      </div>
      <?php
    }

    public function loadMain()
    {
      // Base resources
      require_once($this->pluginPath . '/includes/utils.php');
      require_once($this->pluginPath . '/includes/asset-loader.php');
      require_once($this->pluginPath . '/includes/init-db.php');

      if (!$this->isPHPVersionMet(self::MIN_PHP_VERSION)) {
        add_action('admin_notices', [$this, 'notifyPHPVersion']);
        return;
      }

      if (!$this->isWooCommerceActive()) {
        add_action('admin_notices', [$this, 'notifyWooCommerce']);
        return;
      }

      // Load plugin
      $this->loadClasses();
    }

    private function loadClasses()
    {
      $includePath = $this->pluginPath . '/includes';
      require_once($includePath . '/index.php');
    }

    public function loadTables() {
      require_once($this->pluginPath . '/includes/init-db.php');
      TRUNKRS_WC_InitDB::init();
    }

    private function isWooCommerceActive()
    {
      // Runs on `init`, after all plugins loaded. Checking the class instead of
      // active_plugins avoids a fatal when WooCommerce is listed as active but
      // failed to load (e.g. a broken or half-finished WooCommerce update).
      return class_exists('WooCommerce');
    }

    private function isPHPVersionMet($version)
    {
      return version_compare(PHP_VERSION, $version, '>=');
    }
  }
}

// Conditional so PHP does not hoist these to compile time, which would
// redeclare v1's functions before the conflict guard above can return.
if (!function_exists('TRUNKRS_WC_Bootstrapper')) {
  function TRUNKRS_WC_Bootstrapper()
  {
    return TRUNKRS_WC_Bootstrapper::instance();
  }
}


TRUNKRS_WC_Bootstrapper();
