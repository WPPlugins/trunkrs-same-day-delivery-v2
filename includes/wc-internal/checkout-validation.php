<?php

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Validates that a phone number is present and well-formed whenever a Trunkrs
 * shipment with SMS notifications is about to be placed.
 *
 * Only runs for the classic checkout. Block checkout does not always surface a
 * phone field, so validation is left to the shop owner there.
 * To disable: add_filter('trunkrs_sms_require_phone', '__return_false')
 */

/**
 * Returns true when at least one of the chosen shipping packages uses a
 * Trunkrs shipping rate.
 */
function trunkrs_wc_cart_has_trunkrs_shipping(): bool
{
  $chosen = WC()->session ? WC()->session->get('chosen_shipping_methods', []) : [];
  foreach ($chosen as $method) {
    if (str_starts_with((string) $method, TRUNKRS_WC_Bootstrapper::DOMAIN)) {
      return true;
    }
  }
  return false;
}

/**
 * Basic phone sanity check: must be 7–20 characters of digits, spaces,
 * dashes, parentheses, or a leading '+'.
 */
function trunkrs_wc_is_valid_phone(string $phone): bool
{
  return (bool) preg_match('/^\+?[\d\s\-\(\)]{7,20}$/', trim($phone));
}

// ── Classic checkout only ────────────────────────────────────────────────────
add_action('woocommerce_checkout_process', function () {
  if (!TRUNKRS_WC_Settings::isConfigured()) {
    return;
  }
  if (!TRUNKRS_WC_Settings::isUsesSmsFeature()) {
    return;
  }
  if (!apply_filters('trunkrs_sms_require_phone', true)) {
    return;
  }
  if (!trunkrs_wc_cart_has_trunkrs_shipping()) {
    return;
  }

  // WooCommerce verifies the checkout nonce before woocommerce_after_checkout_validation.
  // phpcs:ignore WordPress.Security.NonceVerification.Missing
  $phone = isset($_POST['billing_phone']) ? trim(sanitize_text_field(wp_unslash($_POST['billing_phone']))) : '';
  if (!trunkrs_wc_is_valid_phone($phone)) {
    wc_add_notice(
      __('A valid phone number is required to receive SMS delivery notifications from Trunkrs.', 'trunkrs-same-day-delivery-v2'),
      'error'
    );
  }
});
