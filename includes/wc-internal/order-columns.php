<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_OrderColumns')) {
  /**
   * Adds a "Trunkrs status" column to the WooCommerce order list and registers
   * a "Cancel Trunkrs shipment" bulk action.
   *
   * Supports both HPOS (High-Performance Order Storage, woocommerce_page_wc-orders)
   * and the legacy post-based order list (edit-shop_order).
   */
  class TRUNKRS_WC_OrderColumns
  {
    /** Human-readable, translatable labels per Trunkrs state code. */
    private static function stateLabels(): array
    {
      return [
        // Announcement / data
        'DATA_PROCESSED'                                  => __('Announced', 'trunkrs-same-day-delivery-v2'),
        'DATA_RECEIVED'                                   => __('Received', 'trunkrs-same-day-delivery-v2'),
        // Sorting
        'SHIPMENT_SORTED'                                 => __('Sorted', 'trunkrs-same-day-delivery-v2'),
        'SHIPMENT_SORTED_AT_SUB_DEPOT'                    => __('Sorted at depot', 'trunkrs-same-day-delivery-v2'),
        // Delivery
        'SHIPMENT_ACCEPTED_BY_DRIVER'                     => __('Accepted by driver', 'trunkrs-same-day-delivery-v2'),
        'SHIPMENT_WITH_DRIVER'                            => __('Out for delivery', 'trunkrs-same-day-delivery-v2'),
        'SHIPMENT_DELIVERED'                              => __('Delivered', 'trunkrs-same-day-delivery-v2'),
        'SHIPMENT_DELIVERED_TO_NEIGHBOR'                  => __('Delivered to neighbour', 'trunkrs-same-day-delivery-v2'),
        'SHIPMENT_NOT_DELIVERED'                          => __('Not delivered', 'trunkrs-same-day-delivery-v2'),
        // Delays
        'SHIPMENT_DELAYED_AFTER_SORTED'                   => __('Delayed after sort', 'trunkrs-same-day-delivery-v2'),
        'SHIPMENT_DELAYED_AFTER_SORTED_AT_SUB_DEPOT'      => __('Delayed at sub depot', 'trunkrs-same-day-delivery-v2'),
        'SHIPMENT_TO_BE_DESTROYED'                        => __('To be destroyed', 'trunkrs-same-day-delivery-v2'),
        // Pickup (collection)
        'PICKUP_DRIVER_ASSIGNED'                          => __('Pickup driver assigned', 'trunkrs-same-day-delivery-v2'),
        'PICKUP_ACCEPTED_BY_DRIVER'                       => __('Pickup accepted', 'trunkrs-same-day-delivery-v2'),
        'PICKUP_PICKED_UP'                                => __('Picked up', 'trunkrs-same-day-delivery-v2'),
        'PICKUP_ARRIVED_ON_TIME'                          => __('Arrived at hub', 'trunkrs-same-day-delivery-v2'),
        // Linehaul
        'LINEHAUL_IN_TRANSIT'                             => __('In transit', 'trunkrs-same-day-delivery-v2'),
        'LINEHAUL_ARRIVED_ON_TIME'                        => __('Arrived at depot', 'trunkrs-same-day-delivery-v2'),
        // Returns
        'RETURN_ASSIGNED_TO_LINEHAUL'                     => __('Return: to linehaul', 'trunkrs-same-day-delivery-v2'),
        'RETURN_ACCEPTED_BY_DRIVER'                       => __('Return: driver accepted', 'trunkrs-same-day-delivery-v2'),
        'RETURN_ACCEPTED_BY_TRUNKRS'                      => __('Return: at Trunkrs', 'trunkrs-same-day-delivery-v2'),
        'RETURN_ASSIGNED_TO_PICKUP'                       => __('Return: to pickup', 'trunkrs-same-day-delivery-v2'),
        'RETURN_ACCEPTED_BY_PICKUP_DRIVER'                => __('Return: pickup accepted', 'trunkrs-same-day-delivery-v2'),
        'RETURN_ACCEPTED_BY_SENDER'                       => __('Return: received by sender', 'trunkrs-same-day-delivery-v2'),
        'RETURN_SHIPMENT_TO_SENDER'                       => __('Returning to sender', 'trunkrs-same-day-delivery-v2'),
        // Changes
        'CHANGE_SHIPMENT_POST_PONED'                      => __('Postponed', 'trunkrs-same-day-delivery-v2'),
        'CHANGE_SHIPMENT_ADDRESS_CHANGED'                 => __('Address changed', 'trunkrs-same-day-delivery-v2'),
        'CHANGE_SHIPMENT_NEIGHBOUR_CHANGED'               => __('Neighbour changed', 'trunkrs-same-day-delivery-v2'),
        'CUSTOMER_SERVICE_OVERRULE'                       => __('CS overrule', 'trunkrs-same-day-delivery-v2'),
        'PARTNER_OVERRULE'                                => __('Partner overrule', 'trunkrs-same-day-delivery-v2'),
        // Exceptions — cancellations
        'EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER'          => __('Cancelled by sender', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_SHIPMENT_CANCELLED_BY_TRUNKRS'         => __('Cancelled by Trunkrs', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_SHIPMENT_DESTROYED'                    => __('Destroyed', 'trunkrs-same-day-delivery-v2'),
        // Exceptions — delivery issues
        'EXCEPTION_SHIPMENT_NOT_ARRIVED'                  => __('Not arrived', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_SHIPMENT_MISS_SORTED'                  => __('Miss-sorted', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_SHIPMENT_DECLINED_BY_DRIVER'           => __('Declined by driver', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_SHIPMENT_MISSING'                      => __('Missing', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_SHIPMENT_LOST'                         => __('Lost', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_SHIPMENT_INVESTIGATE'                  => __('Under investigation', 'trunkrs-same-day-delivery-v2'),
        // Exceptions — pickup
        'EXCEPTION_PICKUP_REFUSED_BY_DRIVER'              => __('Pickup refused', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_PICKUP_NOT_PICKED_UP'                  => __('Not picked up', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_PICKUP_ARRIVED_LATE'                   => __('Pickup arrived late', 'trunkrs-same-day-delivery-v2'),
        // Exceptions — linehaul / return
        'EXCEPTION_LINEHAUL_NOT_ON_LINEHAUL'              => __('Not on linehaul', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_LINEHAUL_ARRIVED_LATE'                 => __('Linehaul arrived late', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_RETURN_NOT_ACCEPTED_BY_LINEHAUL'       => __('Return refused (linehaul)', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_RETURN_NOT_ACCEPTED_BY_PICKUP'         => __('Return refused (pickup)', 'trunkrs-same-day-delivery-v2'),
        'EXCEPTION_RETURN_NOT_ACCEPTED_BY_SENDER'         => __('Return refused (sender)', 'trunkrs-same-day-delivery-v2'),
        // Address
        'ADDRESS_CHANGE_REQUIRED'                         => __('Address change required', 'trunkrs-same-day-delivery-v2'),
      ];
    }

    /** Badge colour categories. */
    private const STATE_COLORS = [
      'green'  => [
        'SHIPMENT_DELIVERED',
        'SHIPMENT_DELIVERED_TO_NEIGHBOR',
        'RETURN_ACCEPTED_BY_SENDER',
      ],
      'blue'   => [
        'DATA_PROCESSED', 'DATA_RECEIVED',
        'SHIPMENT_SORTED', 'SHIPMENT_SORTED_AT_SUB_DEPOT',
        'SHIPMENT_ACCEPTED_BY_DRIVER', 'SHIPMENT_WITH_DRIVER',
        'PICKUP_DRIVER_ASSIGNED', 'PICKUP_ACCEPTED_BY_DRIVER', 'PICKUP_PICKED_UP', 'PICKUP_ARRIVED_ON_TIME',
        'LINEHAUL_IN_TRANSIT', 'LINEHAUL_ARRIVED_ON_TIME',
        'RETURN_ASSIGNED_TO_LINEHAUL', 'RETURN_ACCEPTED_BY_DRIVER', 'RETURN_ACCEPTED_BY_TRUNKRS',
        'RETURN_ASSIGNED_TO_PICKUP', 'RETURN_ACCEPTED_BY_PICKUP_DRIVER',
        'CHANGE_SHIPMENT_POST_PONED', 'CHANGE_SHIPMENT_ADDRESS_CHANGED', 'CHANGE_SHIPMENT_NEIGHBOUR_CHANGED',
        'CUSTOMER_SERVICE_OVERRULE', 'PARTNER_OVERRULE',
      ],
      'orange' => [
        'SHIPMENT_NOT_DELIVERED',
        'SHIPMENT_DELAYED_AFTER_SORTED', 'SHIPMENT_DELAYED_AFTER_SORTED_AT_SUB_DEPOT',
        'RETURN_SHIPMENT_TO_SENDER',
        'SHIPMENT_TO_BE_DESTROYED',
        'ADDRESS_CHANGE_REQUIRED',
        'EXCEPTION_SHIPMENT_NOT_ARRIVED', 'EXCEPTION_SHIPMENT_MISS_SORTED',
        'EXCEPTION_SHIPMENT_DECLINED_BY_DRIVER', 'EXCEPTION_SHIPMENT_INVESTIGATE',
        'EXCEPTION_PICKUP_REFUSED_BY_DRIVER', 'EXCEPTION_PICKUP_NOT_PICKED_UP', 'EXCEPTION_PICKUP_ARRIVED_LATE',
        'EXCEPTION_LINEHAUL_NOT_ON_LINEHAUL', 'EXCEPTION_LINEHAUL_ARRIVED_LATE',
        'EXCEPTION_RETURN_NOT_ACCEPTED_BY_LINEHAUL', 'EXCEPTION_RETURN_NOT_ACCEPTED_BY_PICKUP',
        'EXCEPTION_RETURN_NOT_ACCEPTED_BY_SENDER',
      ],
      'red'    => [
        'EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER', 'EXCEPTION_SHIPMENT_CANCELLED_BY_TRUNKRS',
        'EXCEPTION_SHIPMENT_MISSING', 'EXCEPTION_SHIPMENT_LOST', 'EXCEPTION_SHIPMENT_DESTROYED',
      ],
    ];

    public function __construct()
    {
      // ── Column hooks ──────────────────────────────────────────────────────

      // HPOS
      add_filter('manage_woocommerce_page_wc-orders_columns', [$this, 'addColumn']);
      add_action('manage_woocommerce_page_wc-orders_custom_column', [$this, 'renderColumn'], 10, 2);

      // Legacy posts
      add_filter('manage_shop_order_posts_columns', [$this, 'addColumn']);
      add_action('manage_shop_order_posts_custom_column', [$this, 'renderColumnLegacy'], 10, 2);

      // ── Bulk action hooks ─────────────────────────────────────────────────

      // HPOS
      add_filter('bulk_actions-woocommerce_page_wc-orders', [$this, 'registerBulkActions']);
      add_filter('handle_bulk_actions-woocommerce_page_wc-orders', [$this, 'handleBulkCancel'], 10, 3);

      // Legacy posts
      add_filter('bulk_actions-edit-shop_order', [$this, 'registerBulkActions']);
      add_filter('handle_bulk_actions-edit-shop_order', [$this, 'handleBulkCancel'], 10, 3);

      // Admin notice after bulk cancel completes.
      add_action('admin_notices', [$this, 'renderBulkCancelNotice']);
    }

    // ── Column ────────────────────────────────────────────────────────────────

    /**
     * Inserts the "Trunkrs status" column before the "order_actions" column.
     */
    public function addColumn(array $columns): array
    {
      $insert = ['trunkrs_status' => __('Trunkrs', 'trunkrs-same-day-delivery-v2')];

      if (array_key_exists('order_actions', $columns)) {
        $pos = array_search('order_actions', array_keys($columns));
        return array_merge(
          array_slice($columns, 0, $pos, true),
          $insert,
          array_slice($columns, $pos, null, true)
        );
      }

      return array_merge($columns, $insert);
    }

    /**
     * Renders the column for HPOS (receives WC_Order object directly).
     *
     * @param string   $column
     * @param WC_Order $order
     */
    public function renderColumn(string $column, $order): void
    {
      if ($column !== 'trunkrs_status') return;
      $this->outputBadge($order);
    }

    /**
     * Renders the column for legacy post-based orders (receives post ID).
     *
     * @param string $column
     * @param int    $postId
     */
    public function renderColumnLegacy(string $column, int $postId): void
    {
      if ($column !== 'trunkrs_status') return;
      $order = wc_get_order($postId);
      if ($order) $this->outputBadge($order);
    }

    private function outputBadge(WC_Order $order): void
    {
      // Show parcel count for multi-parcel orders.
      $parcels = TRUNKRS_WC_Utils::getOrderMeta($order, '_trunkrs_wc_parcels');
      if (!empty($parcels) && is_array($parcels) && count($parcels) > 1) {
        $total  = count($parcels);
        $active = count(array_filter($parcels, fn($p) => ($p['state'] ?? '') !== 'CANCELLED'));
        printf(
          '<span class="tr-state-badge tr-state-badge--blue" title="%s">%s</span>',
          esc_attr(sprintf('%d parcels, %d active', $total, $active)),
          /* translators: %d: number of parcels in the shipment */
          esc_html(sprintf(__('%d parcels', 'trunkrs-same-day-delivery-v2'), $total))
        );
        return;
      }

      $state = TRUNKRS_WC_Utils::getOrderMeta($order, '_trunkrs_wc_shipment_state');

      if (empty($state)) {
        $trunkrsMeta = $order->get_meta(TRUNKRS_WC_Bootstrapper::DOMAIN, true);
        if (!empty($trunkrsMeta['trunkrsNr']) && !$trunkrsMeta['isAnnounceFailed']) {
          if (!empty($trunkrsMeta['isCanceled'])) {
            // Cancelled locally before the state meta existed (pre-2.2.21 orders).
            echo '<span class="tr-state-badge tr-state-badge--red">' . esc_html__('Cancelled by sender', 'trunkrs-same-day-delivery-v2') . '</span>';
          } else {
            // Announced but no state update received yet.
            echo '<span class="tr-state-badge tr-state-badge--blue">' . esc_html__('Announced', 'trunkrs-same-day-delivery-v2') . '</span>';
          }
        }
        return;
      }

      $label = self::stateLabels()[$state] ?? $state;
      $color = 'grey';
      foreach (self::STATE_COLORS as $c => $codes) {
        if (in_array($state, $codes, true)) {
          $color = $c;
          break;
        }
      }

      printf(
        '<span class="tr-state-badge tr-state-badge--%s" title="%s">%s</span>',
        esc_attr($color),
        esc_attr($state),
        esc_html($label)
      );
    }

    // ── Bulk actions ──────────────────────────────────────────────────────────

    public function registerBulkActions(array $actions): array
    {
      $actions['trunkrs_cancel'] = __('Cancel Trunkrs shipment', 'trunkrs-same-day-delivery-v2');
      return $actions;
    }

    /**
     * Processes the "Cancel Trunkrs shipment" bulk action.
     *
     * @param string $redirect  The redirect URL after processing.
     * @param string $action    The bulk action slug.
     * @param int[]  $orderIds  Selected order IDs.
     * @return string           The (possibly modified) redirect URL.
     */
    public function handleBulkCancel(string $redirect, string $action, array $orderIds): string
    {
      if ($action !== 'trunkrs_cancel') return $redirect;

      $cancelled = 0;
      $skipped   = 0;

      foreach ($orderIds as $orderId) {
        $trunkrsOrder = new TRUNKRS_WC_Order((int) $orderId);

        if (!$trunkrsOrder->isTrunkrsOrder || empty($trunkrsOrder->trunkrsNr)) {
          $skipped++;
          continue;
        }

        if ($trunkrsOrder->isCancelled) {
          $skipped++;
          continue;
        }

        $trunkrsOrder->cancelShipment();
        $cancelled++;
      }

      $redirect = add_query_arg(
        [
          'trunkrs_cancelled' => $cancelled,
          'trunkrs_skipped'   => $skipped,
        ],
        TRUNKRS_WC_Utils::safeOrdersRedirect($redirect)
      );

      return $redirect;
    }

    public function renderBulkCancelNotice(): void
    {
      // Display-only counters from our own bulk-action redirect.
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      $cancelled = isset($_GET['trunkrs_cancelled']) ? absint(wp_unslash($_GET['trunkrs_cancelled'])) : null;
      if ($cancelled === null) return;

      // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      $skipped = isset($_GET['trunkrs_skipped']) ? absint(wp_unslash($_GET['trunkrs_skipped'])) : 0;

      printf(
        '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
        esc_html(sprintf(
          /* translators: 1: number of shipments cancelled, 2: number of orders skipped */
          __('Trunkrs: %1$d shipment(s) cancelled. %2$d order(s) skipped (not a Trunkrs order or already cancelled).', 'trunkrs-same-day-delivery-v2'),
          $cancelled,
          $skipped
        ))
      );
    }
  }
}

new TRUNKRS_WC_OrderColumns();
