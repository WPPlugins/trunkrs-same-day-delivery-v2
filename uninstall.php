<?php

/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * v1 ("Trunkrs for WooCommerce") uses the same settings option and audit
 * table. If v1 is still installed, only v2's caches are removed so v1 keeps
 * working. Order meta is never removed: it is part of the shop's order history.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
  exit;
}

if (!function_exists('trunkrs_wc2_is_v1_installed')) {
  function trunkrs_wc2_is_v1_installed(): bool
  {
    if (!function_exists('get_plugins')) {
      require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    foreach (array_keys(get_plugins()) as $pluginFile) {
      if (basename($pluginFile) === 'trunkrs-woocommerce.php') {
        return true;
      }
    }

    return false;
  }
}

if (!function_exists('trunkrs_wc2_uninstall_site')) {
  function trunkrs_wc2_uninstall_site(bool $keepSharedData): void
  {
    global $wpdb;

    // Cached rates, timeslots and service areas.
    // "tr_" prefixes are from the pre-release builds.
    $prefixes = [
      'trunkrs_wc_shipping_rates_', 'trunkrs_wc_timeslots_', 'trunkrs_wc_serviceable_area_',
      'tr_shipping_rates_', 'tr_timeslots_', 'tr_serviceable_area_',
    ];
    foreach ($prefixes as $prefix) {
      // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bulk delete by prefix on uninstall.
      $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
        $wpdb->esc_like('_transient_' . $prefix) . '%',
        $wpdb->esc_like('_transient_timeout_' . $prefix) . '%'
      ));
    }

    // v1 keeps its own settings under the legacy option key.
    delete_option('trunkrs_wc_settings');

    // v2-only bookkeeping for the one-time secret rotation on upgrade.
    delete_option('trunkrs_wc_secret_rotated_204');
    delete_transient('trunkrs_wc_secret_rotation_lock');

    if ($keepSharedData) {
      return;
    }

    // Unregister our webhooks at Trunkrs, so the portal stops posting to an
    // endpoint that no longer exists. Best effort: never block the uninstall.
    try {
      if (!defined('TRUNKRS_WC_VERSION')) {
        define('TRUNKRS_WC_VERSION', '2.0.4');
      }
      require_once __DIR__ . '/includes/settings.php';
      require_once __DIR__ . '/includes/api.php';
      foreach (TRUNKRS_WC_Settings::getWebhookIds() as $webhookId) {
        TRUNKRS_WC_Api::removeWebhook((int) $webhookId);
      }
    } catch (Throwable $e) {
      // Ignore: the settings are removed below either way.
    }

    delete_option('wc_tr_plugin-settings');

    $table = $wpdb->prefix . 'trunkrs_rule_audit_log_v3';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- own table, dropped on uninstall.
    $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
  }
}

$trunkrsWc2KeepShared = trunkrs_wc2_is_v1_installed();

if (is_multisite()) {
  foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $trunkrsWc2SiteId) {
    switch_to_blog($trunkrsWc2SiteId);
    trunkrs_wc2_uninstall_site($trunkrsWc2KeepShared);
    restore_current_blog();
  }
} else {
  trunkrs_wc2_uninstall_site($trunkrsWc2KeepShared);
}
