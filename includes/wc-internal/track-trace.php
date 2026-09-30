<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_TrackTrace')) {
  class TRUNKRS_WC_TrackTrace
  {
    public function __construct()
    {
      add_action("woocommerce_email_before_order_table", [$this, "renderTrackTraceLink"], 10, 2);
      add_action("woocommerce_my_account_my_orders_actions", [$this, "renderTrackTraceLinkInAccount"], 10, 2);
    }

    public function renderTrackTraceLink($order, $isAdmin)
    {
      if ($isAdmin)
        return;
      if (!TRUNKRS_WC_Settings::isConfigured())
        return;
      if (!TRUNKRS_WC_Settings::getUseTrackTraceLinks())
        return;

      $trunkrsOrder = new TRUNKRS_WC_Order($order);
      if (!$trunkrsOrder->isTrackTraceAvailable())
        return;

      $trackingLink = $trunkrsOrder->getTrackTraceLink();
      $deliveryDate = $trunkrsOrder->getFormattedDate();

      ?>
      <p style="margin-bottom: 8px;">
        <?php
        echo esc_html(sprintf(
          /* translators: %s: delivery date */
          __('You chose Trunkrs. Your order will be delivered on %s.', 'trunkrs-same-day-delivery-v2'),
          $deliveryDate
        ));
        ?>
        <br/>
        <a href="<?php echo esc_url($trackingLink) ?>">
          <?php esc_html_e('Click here', 'trunkrs-same-day-delivery-v2') ?>
        </a>
        <?php esc_html_e('to go to the Trunkrs Track & Trace', 'trunkrs-same-day-delivery-v2') ?>
      </p>
      <?php
    }

    public function renderTrackTraceLinkInAccount(array $actions, $order): array
    {
      if (!TRUNKRS_WC_Settings::isConfigured())
        return $actions;
      if (!TRUNKRS_WC_Settings::getUseAccountActions())
        return $actions;

      $trunkrsOrder = new TRUNKRS_WC_Order($order);
      if (!$trunkrsOrder->isTrackTraceAvailable())
        return $actions;

      $trackTraceLink = $trunkrsOrder->getTrackTraceLink();
      $actions['trwc_track_trace_' . $trackTraceLink] = [
        'url' => $trackTraceLink,
        'name' => apply_filters(
          'trunkrs_track_trace_account_button',
          __('Track & Trace', 'trunkrs-same-day-delivery-v2')
        ),
      ];

      return $actions;
    }
  }
}

new TRUNKRS_WC_TrackTrace();
