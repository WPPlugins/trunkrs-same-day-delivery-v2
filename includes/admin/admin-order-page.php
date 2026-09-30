<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_AdminOrderPage')) {
  class TRUNKRS_WC_AdminOrderPage
  {
    public function __construct()
    {
      // Legacy (posts-based) orders screen.
      add_action('add_meta_boxes_shop_order', [$this, 'registerMetaBox']);
      // HPOS orders screen (WC 7.1+).
      add_action('add_meta_boxes_woocommerce_page_wc-orders', [$this, 'registerMetaBox']);
    }

    /**
     * Returns the WC_Order from whatever the hook passes (WP_Post in legacy
     * mode, WC_Order in HPOS mode).
     */
    private function resolveOrder(mixed $postOrOrder): ?WC_Order
    {
      if ($postOrOrder instanceof WC_Order) {
        return $postOrOrder;
      }

      return wc_get_order($postOrOrder->ID);
    }

    /**
     * Returns the correct screen ID for add_meta_box() depending on whether
     * HPOS or the legacy post screen is active.
     */
    private function resolveScreen(mixed $postOrOrder): string
    {
      return $postOrOrder instanceof WC_Order
        ? 'woocommerce_page_wc-orders'
        : 'shop_order';
    }

    public function registerMetaBox(mixed $postOrOrder): void
    {
      if (!TRUNKRS_WC_Settings::isConfigured()) {
        return;
      }

      $order = $this->resolveOrder($postOrOrder);
      if (!$order) {
        return;
      }

      $trunkrsOrder = new TRUNKRS_WC_Order($order);
      $screen       = $this->resolveScreen($postOrOrder);

      $logoImg = sprintf(
        '<img class="tr-wc-admin-small-logo" alt="Trunkrs logo" src="%s" />',
        TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-indigo.svg')
      );

      if (!$trunkrsOrder->isTrunkrsOrder) {
        // Non-Trunkrs order: offer a manual announce card.
        add_meta_box(
          'trunkrs_wc_shipment_box',
          $logoImg . __('Trunkrs', 'trunkrs-same-day-delivery-v2'),
          [$this, 'renderForceAnnounceCard'],
          $screen,
          'side',
          'default'
        );
        return;
      }

      $callback = ($trunkrsOrder->isAnnounceFailed && !$trunkrsOrder->isCancelled)
        ? 'renderFailedSideBarContent'
        : 'renderSideBarContent';

      add_meta_box(
        'trunkrs_wc_shipment_box',
        $logoImg . __('Shipment details', 'trunkrs-same-day-delivery-v2'),
        [$this, $callback],
        $screen,
        'side',
        'default'
      );
    }

    public function renderForceAnnounceCard(mixed $postOrOrder): void
    {
      $order = $this->resolveOrder($postOrOrder);
      if (!$order) {
        return;
      }

      $forceAnnounceUrl = wp_nonce_url(admin_url(sprintf(
        'admin-ajax.php?action=trunkrs_wc_force-announce&orderId=%s',
        $order->get_id()
      )), 'trunkrs-wc-admin');
      ?>
      <ul class="wc-tr-shipment-details">
        <li>
          <p><?php esc_html_e('This order was not placed with Trunkrs. You can manually announce it to Trunkrs.', 'trunkrs-same-day-delivery-v2') ?></p>
        </li>
      </ul>
      <ul class="wc-tr-shipment-actions">
        <li class="action-item">
          <a
            href="<?php echo esc_url($forceAnnounceUrl) ?>"
            class="button button-primary"
            title="<?php esc_attr_e('Announce this order to Trunkrs.', 'trunkrs-same-day-delivery-v2') ?>"
          >
            <span class="dashicons dashicons-car"></span>
            <?php esc_html_e('Announce to Trunkrs', 'trunkrs-same-day-delivery-v2') ?>
          </a>
        </li>
      </ul>
      <?php
    }

    public function renderFailedSideBarContent(mixed $postOrOrder): void
    {
      $order = $this->resolveOrder($postOrOrder);
      if (!$order) {
        return;
      }

      $reannounceUrl = wp_nonce_url(admin_url(sprintf(
        'admin-ajax.php?action=trunkrs_wc_reannounce&orderId=%s',
        $order->get_id()
      )), 'trunkrs-wc-admin');

      ?>
      <ul class="wc-tr-shipment-details">
        <li>
          <p>
            <?php esc_html_e('Shipment announcement failed. Please check the address details and whether we deliver to this address.', 'trunkrs-same-day-delivery-v2') ?>
          </p>
        </li>
      </ul>

      <ul class="wc-tr-shipment-actions failed">
        <li class="action-item">
          <a
            href="<?php echo esc_url($reannounceUrl) ?>"
            class="button button-primary"
            title="<?php esc_attr_e('Retry announcing the shipment to Trunkrs.', 'trunkrs-same-day-delivery-v2') ?>"
          >
            <span class="dashicons dashicons-update-alt"></span>
            <?php esc_html_e('Retry', 'trunkrs-same-day-delivery-v2') ?>
          </a>
        </li>
      </ul>
      <?php
    }

    public function renderSideBarContent(mixed $postOrOrder): void
    {
      $order = $this->resolveOrder($postOrOrder);
      if (!$order) {
        return;
      }

      $trunkrsOrder = new TRUNKRS_WC_Order($order);
      $parcels      = $trunkrsOrder->getParcels();
      $orderId      = $order->get_id();
      $hasMultiple  = count($parcels) > 1;

      foreach ($parcels as $index => $parcel) :
        $nr          = $parcel['trunkrsNr'] ?? '';
        $state       = $parcel['state'] ?? 'ANNOUNCED';
        $isCancelled = $state === 'CANCELLED';
        $parcelNum   = $index + 1;
        $classes     = $isCancelled ? 'failed' : '';
      ?>

      <?php if ($hasMultiple || $index > 0) : ?>
        <p class="tr-wc-parcel-header"><strong><?php /* translators: %d: parcel number */ printf(esc_html__('Parcel %d', 'trunkrs-same-day-delivery-v2'), (int) $parcelNum) ?></strong></p>
      <?php endif ?>

      <ul class="wc-tr-shipment-details <?php echo esc_attr($classes) ?>">
        <li>
          <p>
            <b><?php esc_html_e('Trunkrs number', 'trunkrs-same-day-delivery-v2') ?></b>
            :&nbsp;
            <span class="tr-value"><?php echo esc_html($nr) ?></span>
          </p>
        </li>

        <?php if ($isCancelled) : ?>
        <li>
          <p>
            <b><?php esc_html_e('Cancelled', 'trunkrs-same-day-delivery-v2') ?></b>
            :&nbsp;
            <span class="tr-canceled"><?php esc_html_e('Yes', 'trunkrs-same-day-delivery-v2') ?></span>
          </p>
        </li>
        <?php endif ?>
      </ul>

      <ul class="wc-tr-shipment-actions <?php echo esc_attr($classes) ?>">
        <?php if (!$isCancelled) : ?>
          <?php
          $downloadUrl   = wp_nonce_url(admin_url(sprintf('admin-ajax.php?action=trunkrs_wc_download-label&trunkrsNr=%s', $nr)), 'trunkrs-wc-admin');
          $cancelUrl     = wp_nonce_url(admin_url(sprintf('admin-ajax.php?action=trunkrs_wc_cancel-parcel&orderId=%s&trunkrsNr=%s', $orderId, $nr)), 'trunkrs-wc-admin');
          ?>

          <li class="action-item action-item--labels">
            <a
              target="_blank"
              href="<?php echo esc_url($downloadUrl) ?>"
              class="button button-primary"
              title="<?php esc_attr_e('Download the shipping label as PDF.', 'trunkrs-same-day-delivery-v2') ?>"
            >
              <span class="dashicons dashicons-printer"></span>
              <?php esc_html_e('Label (PDF)', 'trunkrs-same-day-delivery-v2') ?>
            </a>
          </li>

          <li class="action-item action-item--danger">
            <a
              href="<?php echo esc_url($cancelUrl) ?>"
              class="cancel-shipment"
              title="<?php esc_attr_e('Cancel this parcel on the Trunkrs platform.', 'trunkrs-same-day-delivery-v2') ?>"
            >
              <?php esc_html_e('Cancel parcel', 'trunkrs-same-day-delivery-v2') ?>
            </a>
          </li>
        <?php endif ?>
      </ul>

      <?php endforeach ?>

      <?php
      // Shared actions: address update, add parcel, print all labels.
      $hasActiveParcels = !empty(array_filter($parcels, fn($p) => ($p['state'] ?? '') !== 'CANCELLED'));
      if ($hasActiveParcels) :
        $updateAddrUrl = wp_nonce_url(admin_url(sprintf('admin-ajax.php?action=trunkrs_wc_update-recipient&orderId=%s', $orderId)), 'trunkrs-wc-admin');
        $addParcelUrl  = wp_nonce_url(admin_url(sprintf('admin-ajax.php?action=trunkrs_wc_add-parcel&orderId=%s', $orderId)), 'trunkrs-wc-admin');

        // Batch label: collect all active trunkrsNrs.
        $activeTrunkrsNrs = array_map(
          fn($p) => $p['trunkrsNr'],
          array_filter($parcels, fn($p) => ($p['state'] ?? '') !== 'CANCELLED')
        );
        $batchUrl = (count($activeTrunkrsNrs) > 1)
          ? wp_nonce_url(admin_url(sprintf(
              'admin-ajax.php?action=trunkrs_wc_batch-labels&trunkrsNrs=%s',
              implode(',', $activeTrunkrsNrs)
            )), 'trunkrs-wc-admin')
          : null;
      ?>
      <ul class="wc-tr-shipment-actions">
        <li class="action-item">
          <a
            href="<?php echo esc_url($updateAddrUrl) ?>"
            class="button"
            title="<?php esc_attr_e('Send the saved delivery address to Trunkrs.', 'trunkrs-same-day-delivery-v2') ?>"
          >
            <span class="dashicons dashicons-location"></span>
            <?php esc_html_e('Update address', 'trunkrs-same-day-delivery-v2') ?>
          </a>
        </li>

        <?php if ($batchUrl) : ?>
        <li class="action-item">
          <a
            target="_blank"
            href="<?php echo esc_url($batchUrl) ?>"
            class="button"
            title="<?php esc_attr_e('Download all labels as a single PDF.', 'trunkrs-same-day-delivery-v2') ?>"
          >
            <span class="dashicons dashicons-printer"></span>
            <?php esc_html_e('Print all labels', 'trunkrs-same-day-delivery-v2') ?>
          </a>
        </li>
        <?php endif ?>

        <li class="action-item">
          <a
            href="<?php echo esc_url($addParcelUrl) ?>"
            class="button"
            title="<?php esc_attr_e('Announce an extra parcel with the same delivery address.', 'trunkrs-same-day-delivery-v2') ?>"
          >
            <span class="dashicons dashicons-plus-alt2"></span>
            <?php esc_html_e('Add parcel', 'trunkrs-same-day-delivery-v2') ?>
          </a>
        </li>
      </ul>
      <?php else : ?>
        <?php $reannounceUrl = wp_nonce_url(admin_url(sprintf('admin-ajax.php?action=trunkrs_wc_reannounce&orderId=%s', $orderId)), 'trunkrs-wc-admin') ?>
        <ul class="wc-tr-shipment-actions">
          <li class="action-item">
            <a
              href="<?php echo esc_url($reannounceUrl) ?>"
              class="button button-primary"
              title="<?php esc_attr_e('Retry announcing the shipment to Trunkrs.', 'trunkrs-same-day-delivery-v2') ?>"
            >
              <span class="dashicons dashicons-update-alt"></span>
              <?php esc_html_e('Re-announce', 'trunkrs-same-day-delivery-v2') ?>
            </a>
          </li>
        </ul>
      <?php endif ?>
      <?php
    }
  }
}

new TRUNKRS_WC_AdminOrderPage();
