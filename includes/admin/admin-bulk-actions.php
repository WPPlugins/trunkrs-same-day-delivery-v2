<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_BulkActions')) {
  /**
   * Adds Trunkrs bulk actions to the WooCommerce orders list.
   *
   * Supported actions:
   *   trunkrs_reannounce  — Re-announce selected orders to Trunkrs.
   *   trunkrs_labels      — Open the label PDF for each selected Trunkrs order.
   *
   * Hooks into both the legacy (shop_order CPT) and HPOS (wc-orders) screens.
   */
  class TRUNKRS_WC_BulkActions
  {
    public function __construct()
    {
      // Register actions on both screens.
      add_filter('bulk_actions-edit-shop_order', [$this, 'addBulkActions']);
      add_filter('bulk_actions-woocommerce_page_wc-orders', [$this, 'addBulkActions']);

      // Handle actions on both screens.
      add_filter('handle_bulk_actions-edit-shop_order', [$this, 'handleBulkAction'], 10, 3);
      add_filter('handle_bulk_actions-woocommerce_page_wc-orders', [$this, 'handleBulkAction'], 10, 3);

      // Show result notices.
      add_action('admin_notices', [$this, 'renderNotices']);
    }

    public function addBulkActions(array $actions): array
    {
      $actions['trunkrs_reannounce']     = __('Trunkrs: Re-announce', 'trunkrs-same-day-delivery-v2');
      $actions['trunkrs_labels']         = __('Trunkrs: Open labels', 'trunkrs-same-day-delivery-v2');
      $actions['trunkrs_force_announce'] = __('Trunkrs: Announce to Trunkrs', 'trunkrs-same-day-delivery-v2');

      return $actions;
    }

    public function handleBulkAction(string $redirectUrl, string $action, array $orderIds): string
    {
      if (!in_array($action, ['trunkrs_reannounce', 'trunkrs_labels', 'trunkrs_force_announce'], true)) {
        return $redirectUrl;
      }

      $processed  = 0;
      $skipped    = 0;
      $labelIds   = [];

      foreach ($orderIds as $orderId) {
        $trunkrsOrder = new TRUNKRS_WC_Order((int) $orderId);

        if ($action === 'trunkrs_force_announce') {
          // An order with a live shipment would get a duplicate. A cancelled
          // or failed one keeps its trunkrsNr but may be announced again.
          if ($trunkrsOrder->hasActiveShipment()) {
            $skipped++;
            continue;
          }
          $trunkrsOrder->announceShipment(true, true);
          $processed++;
          continue;
        }

        if (!$trunkrsOrder->isTrunkrsOrder) {
          continue;
        }

        if ($action === 'trunkrs_reannounce') {
          // Only failed or cancelled shipments are re-announced; an active one
          // would be duplicated (a second shipment for the same parcel).
          if ($trunkrsOrder->hasActiveShipment()) {
            $skipped++;
            continue;
          }
          $trunkrsOrder->announceShipment(true);
          $processed++;
        }

        if ($action === 'trunkrs_labels' && !empty($trunkrsOrder->trunkrsNr) && !$trunkrsOrder->isCancelled) {
          $labelIds[] = (int) $orderId;
          $processed++;
        }
      }

      $redirectUrl = add_query_arg([
        'trunkrs_bulk_action'     => $action,
        'trunkrs_bulk_processed'  => $processed,
        'trunkrs_bulk_skipped'    => $skipped,
        // For labels: pass order IDs to the batch endpoint rather than individual URLs.
        'trunkrs_label_order_ids' => !empty($labelIds) ? implode(',', $labelIds) : '',
      ], TRUNKRS_WC_Utils::safeOrdersRedirect($redirectUrl));

      return $redirectUrl;
    }

    public function renderNotices(): void
    {
      // Display-only counters from our own bulk-action redirect.
      // phpcs:disable WordPress.Security.NonceVerification.Recommended
      $action    = isset($_REQUEST['trunkrs_bulk_action']) ? sanitize_key(wp_unslash($_REQUEST['trunkrs_bulk_action'])) : '';
      $processed = isset($_REQUEST['trunkrs_bulk_processed']) ? absint(wp_unslash($_REQUEST['trunkrs_bulk_processed'])) : 0;
      $skipped   = isset($_REQUEST['trunkrs_bulk_skipped']) ? absint(wp_unslash($_REQUEST['trunkrs_bulk_skipped'])) : 0;
      // phpcs:enable WordPress.Security.NonceVerification.Recommended

      if (empty($action)) {
        return;
      }

      // Both announce actions skip orders that still have a live shipment.
      if ($skipped > 0 && in_array($action, ['trunkrs_force_announce', 'trunkrs_reannounce'], true)) {
        printf(
          '<div class="notice notice-info is-dismissible"><p>%s</p></div>',
          esc_html(sprintf(
            /* translators: %d: number of orders */
            _n(
              '%d order skipped (already announced to Trunkrs).',
              '%d orders skipped (already announced to Trunkrs).',
              $skipped,
              'trunkrs-same-day-delivery-v2'
            ),
            $skipped
          ))
        );
      }

      if ($action === 'trunkrs_force_announce') {
        if ($processed > 0) {
          printf(
            '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
            esc_html(sprintf(
              /* translators: %d: number of orders */
              _n(
                '%d order announced to Trunkrs.',
                '%d orders announced to Trunkrs.',
                $processed,
                'trunkrs-same-day-delivery-v2'
              ),
              $processed
            ))
          );
        }
        return;
      }

      if ($processed === 0) {
        return;
      }

      if ($action === 'trunkrs_reannounce') {
        printf(
          '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
          esc_html(sprintf(
            /* translators: %d: number of shipments */
            _n(
              '%d shipment re-announced to Trunkrs.',
              '%d shipments re-announced to Trunkrs.',
              $processed,
              'trunkrs-same-day-delivery-v2'
            ),
            $processed
          ))
        );
      }

      if ($action === 'trunkrs_labels') {
        // Comma-separated order IDs from our own redirect; the download link it builds is nonce-protected.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $orderIds = isset($_REQUEST['trunkrs_label_order_ids']) ? sanitize_text_field(wp_unslash($_REQUEST['trunkrs_label_order_ids'])) : '';

        printf(
          '<div class="notice notice-info is-dismissible"><p>%s%s</p></div>',
          esc_html(sprintf(
            /* translators: %d: number of labels */
            _n(
              '%d label found. ',
              '%d labels found. ',
              $processed,
              'trunkrs-same-day-delivery-v2'
            ),
            $processed
          )),
          !empty($orderIds)
            ? sprintf(
                '<a href="%s" class="button button-primary" style="margin-left:8px;">%s</a>',
                esc_url(wp_nonce_url(admin_url(sprintf(
                  'admin-ajax.php?action=trunkrs_wc_batch-labels&orderIds=%s',
                  rawurlencode($orderIds)
                )), 'trunkrs-wc-admin')),
                esc_html(__('Download combined PDF', 'trunkrs-same-day-delivery-v2'))
              )
            : ''
        );
      }
    }
  }
}

new TRUNKRS_WC_BulkActions();
