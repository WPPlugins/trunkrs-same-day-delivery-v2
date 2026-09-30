<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_Orders')) {
  class TRUNKRS_WC_Orders
  {
    public function __construct()
    {
      add_action('woocommerce_untrash_order', [$this, 'untrashOrder']);
      add_action('woocommerce_order_refunded', [$this, 'cancelOrder']);
      add_action('woocommerce_order_status_cancelled', [$this, 'cancelOrder']);
      add_action('woocommerce_trash_order', [$this, 'deleteOrder']);
      add_action('woocommerce_checkout_order_processed', [$this, 'createOrder']);
      add_action('woocommerce_store_api_checkout_order_processed', [$this, 'createOrder'], 10);
      add_action('woocommerce_order_status_changed', [$this, 'orderStatusChanged'], 10, 3);
    }

    /**
     * Re-evaluates announcement eligibility when an order reaches a paid
     * status. At checkout time the order is still "pending", so order
     * selection rules that match on status (e.g. "status equals processing")
     * can only pass here. isAnnounceable() guards against double announces:
     * orders that already announced at checkout carry a Trunkrs number.
     */
    public function orderStatusChanged(int $orderId, string $fromStatus, string $toStatus)
    {
      if (!TRUNKRS_WC_Settings::isConfigured())
        return;

      if (!in_array($toStatus, ['processing', 'completed'], true))
        return;

      try {
        $trunkrsOrder = new TRUNKRS_WC_Order($orderId, true, true);

        if (!$trunkrsOrder->isTrunkrsOrder || !$trunkrsOrder->isAnnounceable())
          return;

        $trunkrsOrder->announceShipment();
      } catch (Throwable $e) {
        wc_get_logger()->error('Announcement on status change failed for order ' . $orderId . ': ' . $e->getMessage(), ['source' => 'trunkrs']);
      }
    }

    public function untrashOrder(int $orderId)
    {
      if (!TRUNKRS_WC_Settings::isConfigured())
        return;

      $trunkrsOrder = new TRUNKRS_WC_Order($orderId, true, true);
      if (!$trunkrsOrder->isTrunkrsOrder)
        return;
      $trunkrsOrder->announceShipment(true);
    }

    public function createOrder($orderOrId)
    {
      if (!TRUNKRS_WC_Settings::isConfigured())
        return;

      $orderId = $orderOrId instanceof WC_Order ? $orderOrId->get_id() : (int) $orderOrId;

      try {
        $trunkrsOrder = new TRUNKRS_WC_Order($orderId, true, true);

        if (!$trunkrsOrder->isTrunkrsOrder)
          return;

        $trunkrsOrder->announceShipment();
      } catch (Throwable $e) {
        // Never let announcement errors surface as a WooCommerce checkout failure.
        // The order is still placed; admin can re-announce manually.
        wc_get_logger()->error('Announcement failed for order ' . $orderId . ': ' . $e->getMessage(), ['source' => 'trunkrs']);
      }
    }

    public function deleteOrder(int $orderId)
    {
      if (!TRUNKRS_WC_Settings::isConfigured())
        return;

      $this->cancelOrder($orderId);
    }

    public function cancelOrder(string $orderId)
    {
      if (!TRUNKRS_WC_Settings::isConfigured())
        return;

      $order = new TRUNKRS_WC_Order($orderId);

      // Skip when the shipment is already cancelled. Without this guard a
      // Trunkrs-initiated cancellation webhook (which cancels the WC order and
      // thereby fires this hook) triggers a second, sender-side cancel that
      // overwrites the CANCELLED_BY_TRUNKRS state with CANCELLED_BY_SENDER.
      if ($order->isTrunkrsOrder && !$order->isCancelled) {
        $order->cancelShipment();
      }
    }
  }
}

new TRUNKRS_WC_Orders();
