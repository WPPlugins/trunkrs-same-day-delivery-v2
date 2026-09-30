<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_ProductFields')) {
  /**
   * Adds Trunkrs-specific fields to the WooCommerce product editor.
   *
   * Fields added (under the "Shipping" tab):
   *   _trunkrs_service_level     — per-product service level override
   *   _trunkrs_require_age_check — marks the product as age-restricted
   */
  class TRUNKRS_WC_ProductFields
  {
    public function __construct()
    {
      add_action('woocommerce_product_options_shipping', [$this, 'renderFields']);
      add_action('woocommerce_process_product_meta', [$this, 'saveFields']);
    }

    public function renderFields(): void
    {
      echo '<div class="options_group">';

      woocommerce_wp_select([
        'id'          => '_trunkrs_service_level',
        'label'       => __('Trunkrs: Service level', 'trunkrs-same-day-delivery-v2'),
        'description' => __('Overrides the default service level for this product. Empty = shop default.', 'trunkrs-same-day-delivery-v2'),
        'desc_tip'    => true,
        'options'     => [
          ''                      => __('Shop default', 'trunkrs-same-day-delivery-v2'),
          'SAME_DAY'              => __('Same-day', 'trunkrs-same-day-delivery-v2'),
          'SAME_DAY_FOOD'         => __('Same-day: Fresh', 'trunkrs-same-day-delivery-v2'),
          'SAME_DAY_FROZEN_FOOD'  => __('Same-day: Frozen', 'trunkrs-same-day-delivery-v2'),
        ],
      ]);

      woocommerce_wp_checkbox([
        'id'          => '_trunkrs_require_age_check',
        'label'       => __('Trunkrs: Age verification', 'trunkrs-same-day-delivery-v2'),
        'description' => __('Requires an age check on delivery (e.g. alcohol, tobacco).', 'trunkrs-same-day-delivery-v2'),
        'desc_tip'    => true,
      ]);

      echo '</div>';
    }

    public function saveFields(int $productId): void
    {
      $allowed = ['', 'SAME_DAY', 'SAME_DAY_FOOD', 'SAME_DAY_FROZEN_FOOD'];
      // WooCommerce verifies its product meta nonce before woocommerce_process_product_meta.
      // phpcs:disable WordPress.Security.NonceVerification.Missing
      $level   = isset($_POST['_trunkrs_service_level']) ? sanitize_text_field(wp_unslash($_POST['_trunkrs_service_level'])) : '';

      if (in_array($level, $allowed, true)) {
        update_post_meta($productId, '_trunkrs_service_level', $level);
      }

      $ageCheck = isset($_POST['_trunkrs_require_age_check']) ? '1' : '0';
      // phpcs:enable WordPress.Security.NonceVerification.Missing
      update_post_meta($productId, '_trunkrs_require_age_check', $ageCheck);
    }
  }
}

new TRUNKRS_WC_ProductFields();
