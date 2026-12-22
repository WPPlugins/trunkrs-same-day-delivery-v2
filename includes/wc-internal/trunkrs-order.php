<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_Order')) {
  class TRUNKRS_WC_Order
  {
    public const TYCHE_DELIVERY_DATE_KEY = 'Delivery Date';

    public const TYCHE_DELIVERY_DATE_PREFIX = '_orddd';
    public const TYCHE_DELIVERY_DATE_TIMESTAMP_POSTFIX = 'timestamp';
    public const YITH_DELIVER_DATE_META = 'ywcdd_order_delivery_date';
    public const YITH_SHIPPING_DATE_META = 'ywcdd_order_shipping_date';

    /** Unix timestamp of the chosen delivery date (set by datepicker or third-party plugin). */
    public const SELF_DELIVERY_DATE_META = '_trunkrs_wc_delivery_date_ts';

    /** V2 timeslot ID chosen by the customer at checkout. */
    public const TIMESLOT_ID_META = '_trunkrs_wc_timeslot_id';

    /** Service level for this shipment: SAME_DAY | SAME_DAY_FOOD | SAME_DAY_FROZEN_FOOD */
    public const SERVICE_LEVEL_META = '_trunkrs_wc_service_level';

    public const DELIVERY_DATE_KEY = 'deliveryDate';
    public const CUT_OFF_TIME_KEY = 'cutOffTime';

    var $auditLog = null;

    /**
     * @var WC_Order The order of the order.
     */
    var $order;

    /**
     * @var bool Flag whether this is a Trunkrs order.
     */
    var $isTrunkrsOrder = false;

    /**
     * @var string The Trunkrs number.
     */
    var $trunkrsNr;

    /**
     * @var string The delivery date in ISO-8601 format.
     */
    var $deliveryDate;

    /**
     * @var bool Flag whether this shipment has been canceled.
     */
    var $isCancelled;

    /**
     * @var bool Flag whether the announcement of this shipment has failed.
     */
    var $isAnnounceFailed = true;

    /**
     * @var array|string|false The order meta-data related to the Trunkrs integration.
     */
    var $orderMeta;

    /**
     * @param $orderOrOrderId int|WC_Order The WooCommerce order instance.
     * @param bool $withMeta bool Flag whether to also parse meta data details.
     */
    public function __construct($orderOrOrderId, bool $withMeta = true, bool $withLogging = false)
    {
      $this->order = $orderOrOrderId instanceof WC_Order
        ? $orderOrOrderId
        : wc_get_order($orderOrOrderId);

      $this->init($withMeta, $withLogging);
    }

    public function getAuditLog(): TRUNKRS_WC_AuditLog {
      if (empty($this->auditLog)) {
        $this->auditLog = new TRUNKRS_WC_AuditLog($this->order->get_id());
      }
      return $this->auditLog;
    }

    public function makeLogEntry(string $title, string $details) {
      $auditLog = $this->getAuditLog();

      $auditLog->createEntry($title, $details, TRUNKRS_WC_LogType::PLAIN_LOG);
      return $auditLog;
    }

    private function closeLogEntry() {
      if (empty($this->auditLog)) {
        return;
      }

      $this->auditLog->saveLog();
      $this->auditLog = null;
    }

    private function isTrunkrsOrder(bool $withLogging)
    {
      try {
        if (!empty($this->orderMeta) && is_array($this->orderMeta)) {
          return true;
        }

        $shippingAddress = $this->order->get_address('shipping');
        $isMinimumDetailsSet = !empty($shippingAddress['address_1'])
          && !empty($shippingAddress['postcode'])
          && !empty($shippingAddress['city'])
          && !empty($this->order->get_billing_email());

        if (!$isMinimumDetailsSet) {
          $this->makeLogEntry(
            'Trunkrs order eligibility check',
            'Order doesn\'t have the required details to be announced with Trunkrs. Details required: Address & email.'
          );
          return false;
        }

        if (TRUNKRS_WC_Settings::getUseAllOrdersAreTrunkrsActions()) {
          $this->makeLogEntry(
            'Trunkrs order eligibility check',
            'Order is for Trunkrs because all orders are declared to be for Trunkrs.'
          );
          return true;
        }

        if (TRUNKRS_WC_Settings::isRuleEngineEnabled()) {
          $ruleSet = new TRUNKRS_WC_RuleSet(TRUNKRS_WC_Settings::getOrderRuleSet());
          return $ruleSet->matchOrder($this, $withLogging);
        }

        $shippingItem = $this->order->get_items('shipping');
        foreach ($shippingItem as $item) {
          $shippingMethodId = $item->get_method_id();
          if ($shippingMethodId === TRUNKRS_WC_Bootstrapper::DOMAIN) {
            $this->makeLogEntry(
              'Trunkrs order eligibility check',
              'Order is for Trunkrs, because client selected the Trunkrs shipment method.'
            );
            return true;
          }

          $this->makeLogEntry(
            'Trunkrs order eligibility check',
            "Order is not for Trunkrs, shipment method [$shippingMethodId] has been selected."
          );
        }

        return false;
      } finally {
        if ($withLogging) {
          $this->closeLogEntry();
        }
      }
    }

    private function init(bool $withMeta, bool $withLogging = false)
    {
      $this->orderMeta = $this->order->get_meta(TRUNKRS_WC_Bootstrapper::DOMAIN, true);
      $this->isTrunkrsOrder = $this->isTrunkrsOrder($withLogging);

      if (!$this->isTrunkrsOrder || !$withMeta) {
        return;
      }

      // When no meta is available stop processing
      if (empty($this->orderMeta) || !is_array($this->orderMeta))
        return;

      $this->trunkrsNr = $this->orderMeta['trunkrsNr'];
      $this->deliveryDate = $this->orderMeta['deliveryDate'];
      $this->isCancelled = $this->orderMeta['isCanceled'];
      $this->isAnnounceFailed = $this->orderMeta['isAnnounceFailed'];
    }

    private function getTychePluginMeta()
    {
      $meta = TRUNKRS_WC_Utils::findInArray(
        $this->order->get_meta_data(),
        function ($metaItem) {
          $data = $metaItem->get_data();
          $startsWithPrefix = substr($data['key'], 0, strlen(self::TYCHE_DELIVERY_DATE_PREFIX)) === self::TYCHE_DELIVERY_DATE_PREFIX;
          $endsWithPostFix = substr($data['key'], -strlen(self::TYCHE_DELIVERY_DATE_TIMESTAMP_POSTFIX)) === self::TYCHE_DELIVERY_DATE_TIMESTAMP_POSTFIX;

          return $startsWithPrefix && $endsWithPostFix;
        }
      );

      return is_null($meta) ? null : $meta->get_data();
    }

    private function getDeliveryDate($item)
    {
      $deliveryDatePlugin = $this->getTychePluginMeta();

      if (isset($deliveryDatePlugin)) {
        $parsed = DateTime::createFromFormat('U', $deliveryDatePlugin['value']);
        if ($parsed !== false) {
          return TRUNKRS_WC_Utils::format8601Date($parsed);
        }
      }

      $deliveryDatePlugin = $this->order->get_meta(self::YITH_DELIVER_DATE_META);
      if (isset($deliveryDatePlugin)) {
        $parsed = DateTime::createFromFormat('Y-m-d', $deliveryDatePlugin);
        if ($parsed !== false) {
          return TRUNKRS_WC_Utils::format8601Date($parsed);
        }
      }

      $deliveryDateSelf = TRUNKRS_WC_Utils::getOrderMeta($this->order, self::SELF_DELIVERY_DATE_META);
      if (isset($deliveryDateSelf)) {
        $parsed = DateTime::createFromFormat('U', $deliveryDateSelf);
        if ($parsed !== false) {
          return TRUNKRS_WC_Utils::format8601Date($parsed);
        }
      }

      return !isset($item)
        ? null
        : $item->get_meta(self::DELIVERY_DATE_KEY);
    }

    private function setDeliveryDate() {
      $dateValue = TRUNKRS_WC_Utils::parse8601($this->deliveryDate);
      if (!$dateValue) return;
      $dateValue->setTime(12, 0, 0);

      $tycheMeta = $this->getTychePluginMeta();
      if (!empty($tycheMeta)) {
        $dateString = $dateValue->format('d F, Y');
        $dateStamp = $dateValue->getTimestamp();

        $this->order->update_meta_data(self::TYCHE_DELIVERY_DATE_KEY, $dateString);
        $this->order->update_meta_data($tycheMeta['key'], $dateStamp);
        $this->order->save();
      }

      $yithMeta = $this->order->get_meta(self::YITH_DELIVER_DATE_META);
      if (!empty($yithMeta)) {
        $dateString = $dateValue->format('Y-m-d');

        $this->order->update_meta_data(self::YITH_DELIVER_DATE_META, $dateString);
        $this->order->update_meta_data(self::YITH_SHIPPING_DATE_META, $dateString);
        $this->order->save();
      }

      $selfMeta = TRUNKRS_WC_Utils::getOrderMeta($this->order, self::SELF_DELIVERY_DATE_META);
      if (!empty($selfMeta)) {
        TRUNKRS_WC_Utils::updateOrderMeta($this->order, self::SELF_DELIVERY_DATE_META, $dateValue->getTimestamp());
        $this->order->save();
      }
    }

    /**
     * Checks whether this order can be announced in its current state.
     * @return bool Value representing whether this order can be announced.
     */
    public function isAnnounceable(): bool
    {
      return (!isset($this->trunkrsNr) || $this->isAnnounceFailed)
        && !$this->isCancelled
        && !empty($this->order->get_address('shipping'));
    }

    /**
     * Whether this order already has a live Trunkrs shipment (announced, not
     * failed, not cancelled). Announcing such an order again creates a second
     * shipment for the same parcel, so manual announce actions must skip it.
     */
    public function hasActiveShipment(): bool
    {
      return $this->isTrunkrsOrder
        && !empty($this->trunkrsNr)
        && !$this->isAnnounceFailed
        && !$this->isCancelled;
    }

    /**
     * Formats the delivery date in a human-readable format.
     * @return string The formatted delivery date.
     */
    public function getFormattedDate(): string
    {
      if (empty($this->deliveryDate))
        return '';

      $date = TRUNKRS_WC_Utils::parse8601($this->deliveryDate);
      return $date ? $date->format('Y-m-d') : '';
    }

    /**
     * Retrieves whether this order has an available Track&Trace link.
     * @return bool Flag whether track&trace link is available.
     */
    public function isTrackTraceAvailable(): bool
    {
      return $this->isTrunkrsOrder && !$this->isAnnounceFailed;
    }

    /**
     * Creates a track&trace link for this order's shipment.
     * @return string The track&trace link.
     */
    public function getTrackTraceLink(): string
    {
      $postalCode = $this->order->get_shipping_postcode();
      return TRUNKRS_WC_Settings::getTrackTraceBaseUrl() . $this->trunkrsNr . '/' . $postalCode;
    }

    /**
     * Resolves the service level for this order.
     *
     * A level stored on the order (from an earlier announcement) wins. Otherwise
     * each item gets its own level: the product's override, else the strictest
     * matching category rule, else the shop default. The order then ships under
     * the strictest item level, so one frozen product in a mixed order makes the
     * whole shipment frozen, whichever position it has in the cart.
     *
     * @return string One of SAME_DAY | SAME_DAY_FOOD | SAME_DAY_FROZEN_FOOD
     */
    private function resolveServiceLevel(): string
    {
      // Per-order override stored on the order itself.
      $orderLevel = TRUNKRS_WC_Utils::getOrderMeta($this->order, self::SERVICE_LEVEL_META);
      if (!empty($orderLevel)) {
        return $orderLevel;
      }

      $default       = TRUNKRS_WC_Settings::getDefaultServiceLevel();
      $categoryRules = TRUNKRS_WC_Settings::getCategoryServiceLevels();
      $itemLevels    = [];

      foreach ($this->order->get_items() as $item) {
        $productId = $item->get_product_id();

        $productLevel = get_post_meta($productId, '_trunkrs_service_level', true);
        if (!empty($productLevel)) {
          $itemLevels[] = $productLevel;
          continue;
        }

        $categoryLevels = [];
        if (!empty($categoryRules)) {
          // wc_get_product_cat_ids() includes every parent category, so a rule
          // on "Alcohol" also matches a product filed only under "Alcohol > Wine".
          $categoryIds = wc_get_product_cat_ids($productId);
          foreach ($categoryRules as $rule) {
            if (in_array((int) $rule['categoryId'], $categoryIds, true)) {
              $categoryLevels[] = $rule['serviceLevel'];
            }
          }
        }

        $itemLevels[] = TRUNKRS_WC_Utils::strictestServiceLevel($categoryLevels) ?? $default;
      }

      return TRUNKRS_WC_Utils::strictestServiceLevel($itemLevels) ?? $default;
    }

    /**
     * Builds the featureCodes payload for this order.
     *
     * - requireAgeCheck: true if any product in the order has _trunkrs_require_age_check = '1'
     * - requireProofOfDelivery / usesSmsFeature: shop-wide defaults
     * - maxDeliveryAttempts / maxTimeOutsideFreezer: only included for frozen food
     *
     * @param string $serviceLevel The resolved service level for this shipment.
     * @return array|null featureCodes array, or null if all are defaults/empty.
     */
    private function resolveFeatureCodes(string $serviceLevel): ?array
    {
      $codes = [];

      // Per-product age check: true if any item requires it (explicit meta or category rule).
      $ageCheckCategoryIds = TRUNKRS_WC_Settings::getAgeCheckCategoryIds();
      foreach ($this->order->get_items() as $item) {
        $productId = $item->get_product_id();
        if (get_post_meta($productId, '_trunkrs_require_age_check', true) === '1') {
          $codes['requireAgeCheck'] = true;
          break;
        }
        if (!empty($ageCheckCategoryIds)) {
          $categoryIds = wc_get_product_cat_ids($productId); // includes parent categories (Alcohol > Wine)
          if (!empty(array_intersect($ageCheckCategoryIds, $categoryIds))) {
            $codes['requireAgeCheck'] = true;
            break;
          }
        }
      }
      // Shop-wide age check toggle.
      if (TRUNKRS_WC_Settings::isRequireAgeCheck()) {
        $codes['requireAgeCheck'] = true;
      }

      if (TRUNKRS_WC_Settings::isRequireProofOfDelivery()) {
        $codes['requireProofOfDelivery'] = true;
      }

      // Order total threshold: force PoD for high-value orders.
      // Uses the product value including VAT and before discounts, so coupon
      // codes don't bypass the threshold.
      $podMinTotal = TRUNKRS_WC_Settings::getPodMinOrderTotal();
      if ($podMinTotal > 0 && TRUNKRS_WC_Utils::orderItemsValue($this->order, false) >= $podMinTotal) {
        $codes['requireProofOfDelivery'] = true;
      }

      // Per-category PoD trigger.
      $podCategoryIds = TRUNKRS_WC_Settings::getPodCategoryIds();
      if (!isset($codes['requireProofOfDelivery']) && !empty($podCategoryIds)) {
        foreach ($this->order->get_items() as $item) {
          $productId  = $item->get_product_id();
          $categoryIds = wc_get_product_cat_ids($productId); // includes parent categories (Alcohol > Wine)
          if (!empty(array_intersect($podCategoryIds, $categoryIds))) {
            $codes['requireProofOfDelivery'] = true;
            break;
          }
        }
      }

      if (TRUNKRS_WC_Settings::isUsesSmsFeature()) {
        $codes['usesSmsFeature'] = true;
      }

      // Order total threshold: force SMS for high-value orders.
      // Same value as the PoD threshold: including VAT, before discounts.
      $smsMinTotal = TRUNKRS_WC_Settings::getSmsMinOrderTotal();
      if ($smsMinTotal > 0 && TRUNKRS_WC_Utils::orderItemsValue($this->order, false) >= $smsMinTotal) {
        $codes['usesSmsFeature'] = true;
      }

      // Per-category SMS trigger.
      $smsCategoryIds = TRUNKRS_WC_Settings::getSmsCategoryIds();
      if (!isset($codes['usesSmsFeature']) && !empty($smsCategoryIds)) {
        foreach ($this->order->get_items() as $item) {
          $productId   = $item->get_product_id();
          $categoryIds = wc_get_product_cat_ids($productId); // includes parent categories (Alcohol > Wine)
          if (!empty(array_intersect($smsCategoryIds, $categoryIds))) {
            $codes['usesSmsFeature'] = true;
            break;
          }
        }
      }

      // Frozen-food-specific codes — only relevant for SAME_DAY_FROZEN_FOOD.
      if ($serviceLevel === 'SAME_DAY_FROZEN_FOOD') {
        $codes['maxDeliveryAttempts']  = TRUNKRS_WC_Settings::getMaxDeliveryAttempts();
        // Portal expects seconds; the setting is stored and displayed in hours.
        $codes['maxTimeOutsideFreezer'] = TRUNKRS_WC_Settings::getMaxTimeOutsideFreezer() * 3600;
      }

      return empty($codes) ? null : $codes;
    }

    /**
     * Resolves the shipment reference for announcements. Merchants can opt in
     * to a human-readable reference that starts with the order number (shown
     * in the Trunkrs portal, plays nice with sequential-order-number plugins).
     * A short suffix from the random order key keeps the reference globally
     * unique — core uses the reference verbatim as parcel barcode for
     * custom-label merchants and rejects duplicates across all merchants.
     * The default remains the order key for backward compatibility.
     */
    private function getShipmentReference(): string
    {
      $orderKey = $this->order->get_order_key();

      if (TRUNKRS_WC_Settings::isOrderNumberReferenceEnabled()) {
        $orderNumber = (string) $this->order->get_order_number();
        if ($orderNumber !== '') {
          return $orderNumber . '-' . substr($orderKey, -6);
        }
      }

      return $orderKey;
    }

    /**
     * Announces the order as a new shipment to the Trunkrs V2 API.
     *
     * @param bool $force            Skip the isAnnounceable() guard.
     * @param bool $isManualOverride True when the merchant manually overrides the shipping
     *                               carrier — appends '-XWC' to the barcode reference and
     *                               stores _trunkrs_wc_manual_announce on the order for internal tracking.
     */
    public function announceShipment(bool $force = false, bool $isManualOverride = false)
    {
      if (!$force && !$this->isAnnounceable()) return;

      $shippingItem = TRUNKRS_WC_Utils::firstInIterable($this->order->get_items('shipping'));

      // V2 uses timeslot ID; fall back to null if not set (API picks next available slot).
      $timeSlotId = (int) TRUNKRS_WC_Utils::getOrderMeta($this->order, self::TIMESLOT_ID_META) ?: null;

      // If no timeslot from the native datepicker, use the portal timeslot ID
      // stored in the selected shipping rate's meta (set by multi-rate checkout).
      if (empty($timeSlotId) && isset($shippingItem)) {
        $portalTimeslotId = (int) $shippingItem->get_meta('timeslotId');
        if ($portalTimeslotId > 0) {
          $timeSlotId = $portalTimeslotId;
        }
      }

      $serviceLevel = $this->resolveServiceLevel();
      $featureCodes = $this->resolveFeatureCodes($serviceLevel);
      $reference    = $this->getShipmentReference() . ($isManualOverride ? '-XWC' : '');

      $shipment = TRUNKRS_WC_Api::announceShipment(
        $this->order,
        $reference,
        $timeSlotId,
        $serviceLevel,
        $featureCodes,
        TRUNKRS_WC_Utils::getThirdPartyDeliveryDate($this->order)
      );

      if (isset($shippingItem)) {
        $shippingItem->delete_meta_data(self::DELIVERY_DATE_KEY);
        $shippingItem->delete_meta_data(self::CUT_OFF_TIME_KEY);
        $shippingItem->save_meta_data();
      }

      if (is_null($shipment)) {
        $this->isAnnounceFailed = true;
        $this->save();
        return;
      }

      // Integrations API response: AnnouncedShipmentResult.
      // Field names differ from the microservices: trunkrsNumber (not trunkrsNr),
      // deliveryWindow.open (not timeSlot.deliveryWindow.start).
      $this->trunkrsNr      = (string) ($shipment->trunkrsNumber ?? '');
      $this->deliveryDate   = isset($shipment->deliveryWindow) ? ($shipment->deliveryWindow->open ?? null) : null;
      $this->isCancelled    = false;
      $this->isAnnounceFailed = false;

      // On re-announcement from a cancelled/on-hold state: clear the old shipment
      // state badge and reset the WC order status to processing.
      // applyStatusUpdate() guards against moving away from terminal statuses, so
      // we do this explicitly here. Only runs for re-announcements — fresh
      // announcements are not affected.
      if (in_array($this->order->get_status(), ['cancelled', 'on-hold'], true)) {
        TRUNKRS_WC_Utils::deleteOrderMeta($this->order, '_trunkrs_wc_shipment_state');
        $this->order->update_status(
          'processing',
          __('Trunkrs shipment re-announced.', 'trunkrs-same-day-delivery-v2')
        );
      }

      // Persist the resolved service level so re-announcements use the same level
      // even if shop defaults or product meta change later.
      TRUNKRS_WC_Utils::updateOrderMeta($this->order, self::SERVICE_LEVEL_META, $serviceLevel);

      TRUNKRS_WC_ShipmentTracking::setTrackingInfo(
        $this->order->get_id(),
        $this->trunkrsNr,
        $this->getTrackTraceLink(),
        $this->deliveryDate
      );

      $this->save();

      if ($isManualOverride) {
        TRUNKRS_WC_Utils::updateOrderMeta($this->order, '_trunkrs_wc_manual_announce', '1');
        $this->order->save();
      }
    }

    /**
     * Finds a WC_Order that has been announced to Trunkrs with the given Trunkrs number.
     * @param string $trunkrsNr The Trunkrs shipment number.
     * @return WC_Order|null
     */
    public static function findByTrunkrsNr(string $trunkrsNr): ?WC_Order
    {
      // Webhooks only carry the Trunkrs number, so a meta lookup is the only way to find the order.
      $orders = wc_get_orders([
        'limit'        => 1,
        'meta_key'     => '_trunkrs_nr', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        'meta_value'   => $trunkrsNr, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        'meta_compare' => '=',
      ]);

      return !empty($orders) ? $orders[0] : null;
    }

    /**
     * Maps a Trunkrs V2 ShipmentState code to a WooCommerce order status and applies it.
     * Silently no-ops for informational states that have no actionable WC mapping,
     * or if the order is already in a terminal state.
     *
     * @param string $stateCode V2 ShipmentState enum value (e.g. "SHIPMENT_DELIVERED").
     */
    public function applyStatusUpdate(string $stateCode): void
    {
      // V2 ShipmentState → WooCommerce order status
      // Informational in-transit states (DATA_RECEIVED, SHIPMENT_SORTED, etc.) are intentionally
      // omitted — they don't map to a meaningful WC status change.
      $statusMap = [
        // Delivered
        'SHIPMENT_DELIVERED'                    => 'completed',
        'SHIPMENT_DELIVERED_TO_NEIGHBOR'        => 'completed',
        // Cancelled by any party
        'EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER'   => 'cancelled',
        'EXCEPTION_SHIPMENT_CANCELLED_BY_TRUNKRS'  => 'cancelled',
        // Needs merchant attention
        'SHIPMENT_NOT_DELIVERED'                => 'on-hold',
        'RETURN_SHIPMENT_TO_SENDER'             => 'on-hold',
        'EXCEPTION_SHIPMENT_NOT_ARRIVED'        => 'on-hold',
        'EXCEPTION_SHIPMENT_MISS_SORTED'        => 'on-hold',
        'EXCEPTION_SHIPMENT_DECLINED_BY_DRIVER' => 'on-hold',
        'EXCEPTION_SHIPMENT_MISSING'            => 'on-hold',
        'EXCEPTION_SHIPMENT_LOST'               => 'on-hold',
        'EXCEPTION_SHIPMENT_INVESTIGATE'        => 'on-hold',
        'EXCEPTION_SHIPMENT_DESTROYED'          => 'on-hold',
        'ADDRESS_CHANGE_REQUIRED'               => 'on-hold',
      ];

      // Apply merchant overrides. A value of 'none' disables the mapping for
      // that state code; any other non-empty value replaces the default.
      foreach (TRUNKRS_WC_Settings::getStatusMapping() as $code => $override) {
        if ($override === 'none' || $override === '') {
          unset($statusMap[$code]);
        } else {
          $statusMap[$code] = $override;
        }
      }

      $wcStatus = $statusMap[$stateCode] ?? null;
      if (empty($wcStatus)) {
        return;
      }

      // Never complete an order that has not been paid. "Completed" releases
      // downloadable products and signals the shop that the order is fulfilled,
      // so a delivery event (which is authenticated only by the webhook secret)
      // must not complete an unpaid order. Paid statuses (processing, completed)
      // and cash-on-delivery orders already placed as processing pass is_paid();
      // orders still pending/on-hold/failed do not and are left untouched.
      // A merchant can override via the filter if their flow needs it.
      if (
        $wcStatus === 'completed'
        && !$this->order->is_paid()
        && !apply_filters('trunkrs_allow_complete_unpaid', false, $this->order)
      ) {
        return;
      }

      // Don't overwrite already-terminal WC statuses.
      if (in_array($this->order->get_status(), ['completed', 'cancelled', 'refunded'], true)) {
        return;
      }

      $this->order->update_status(
        $wcStatus,
        /* translators: %s: Trunkrs shipment state code */
        sprintf(__('Trunkrs delivery status: %s', 'trunkrs-same-day-delivery-v2'), $stateCode)
      );
    }

    /**
     * Cancels the shipment attached to this order.
     */
    public function cancelShipment()
    {
      // Never announced (e.g. a Trunkrs order whose announcement failed): nothing to cancel.
      if (empty($this->trunkrsNr)) {
        return;
      }

      $isSuccess = TRUNKRS_WC_Api::cancelShipment($this->trunkrsNr);

      if ($isSuccess) {
        $this->order->add_order_note(sprintf(
          /* translators: %s: Trunkrs shipment number */
          __("Trunkrs shipment '%s' has been cancelled.", 'trunkrs-same-day-delivery-v2'),
          $this->trunkrsNr
        ));

        // Also mark this parcel as cancelled in the parcels array.
        $this->updateParcelState($this->trunkrsNr, 'CANCELLED');

        // Extra parcels are separate shipments: cancel them too, otherwise a
        // cancelled order leaves them live and they still get delivered.
        foreach ($this->getParcels() as $parcel) {
          $parcelNr = (string) ($parcel['trunkrsNr'] ?? '');
          if ($parcelNr === '' || $parcelNr === $this->trunkrsNr || ($parcel['state'] ?? '') === 'CANCELLED') {
            continue;
          }
          if (TRUNKRS_WC_Api::cancelShipment($parcelNr)) {
            $this->updateParcelState($parcelNr, 'CANCELLED');
            $this->order->add_order_note(sprintf(
              /* translators: %s: Trunkrs shipment number */
              __("Trunkrs parcel '%s' cancelled.", 'trunkrs-same-day-delivery-v2'),
              $parcelNr
            ));
          }
        }

        $this->markCancelledLocally();
        return;
      }

      $this->order->add_order_note(sprintf(
        /* translators: %s: Trunkrs shipment number */
        __("Trunkrs shipment '%s' could not be cancelled. Cancel it in the Trunkrs portal, or try again from the Shipment details box.", 'trunkrs-same-day-delivery-v2'),
        $this->trunkrsNr
      ));
    }

    // -----------------------------------------------------------------
    // Multi-parcel support
    // -----------------------------------------------------------------

    /**
     * Returns all parcels for this order.
     * Each parcel: ['trunkrsNr' => string, 'state' => string, 'deliveryDate' => string].
     * For backward compatibility, if _trunkrs_wc_parcels is empty, builds a single-entry
     * array from the primary shipment meta.
     *
     * @return array<int, array{trunkrsNr: string, state: string, deliveryDate: string}>
     */
    public function getParcels(): array
    {
      $parcels = TRUNKRS_WC_Utils::getOrderMeta($this->order, '_trunkrs_wc_parcels');
      if (!empty($parcels) && is_array($parcels)) {
        return $parcels;
      }

      // Backward compatible: build from primary shipment.
      if (empty($this->trunkrsNr)) {
        return [];
      }

      $state = $this->isCancelled ? 'CANCELLED' : ($this->isAnnounceFailed ? 'FAILED' : 'ANNOUNCED');
      return [[
        'trunkrsNr'    => $this->trunkrsNr,
        'state'        => $state,
        'deliveryDate' => $this->deliveryDate ?? '',
      ]];
    }

    /**
     * Adds an extra parcel to this order by announcing a new shipment
     * with the same recipient address. Returns the new trunkrsNr or null on failure.
     */
    public function addParcel(): ?string
    {
      $shippingItem = TRUNKRS_WC_Utils::firstInIterable($this->order->get_items('shipping'));

      $timeSlotId = (int) TRUNKRS_WC_Utils::getOrderMeta($this->order, self::TIMESLOT_ID_META) ?: null;
      if (empty($timeSlotId) && isset($shippingItem)) {
        $portalTimeslotId = (int) $shippingItem->get_meta('timeslotId');
        if ($portalTimeslotId > 0) {
          $timeSlotId = $portalTimeslotId;
        }
      }

      $serviceLevel = $this->resolveServiceLevel();
      $featureCodes = $this->resolveFeatureCodes($serviceLevel);

      // Use a unique reference per parcel to avoid barcode conflicts.
      $parcels     = $this->getParcels();
      $parcelIndex = count($parcels) + 1;
      $reference   = $this->getShipmentReference() . '-' . $parcelIndex;

      $shipment = TRUNKRS_WC_Api::announceShipment(
        $this->order,
        $reference,
        $timeSlotId,
        $serviceLevel,
        $featureCodes,
        TRUNKRS_WC_Utils::getThirdPartyDeliveryDate($this->order)
      );

      if (is_null($shipment)) {
        return null;
      }

      $newTrunkrsNr    = (string) ($shipment->trunkrsNumber ?? '');
      $newDeliveryDate = $shipment->deliveryWindow->open ?? '';

      // Add to parcels array.
      $parcels[] = [
        'trunkrsNr'    => $newTrunkrsNr,
        'state'        => 'ANNOUNCED',
        'deliveryDate' => $newDeliveryDate,
      ];
      TRUNKRS_WC_Utils::updateOrderMeta($this->order, '_trunkrs_wc_parcels', $parcels);
      $this->order->save();

      $this->order->add_order_note(sprintf(
        /* translators: %s: Trunkrs shipment number */
        __("Extra Trunkrs parcel added: %s", 'trunkrs-same-day-delivery-v2'),
        $newTrunkrsNr
      ));

      return $newTrunkrsNr;
    }

    /**
     * Cancels a single parcel by trunkrsNr. Does not affect other parcels.
     */
    public function cancelParcel(string $trunkrsNr): bool
    {
      $isSuccess = TRUNKRS_WC_Api::cancelShipment($trunkrsNr);
      if (!$isSuccess) {
        return false;
      }

      $this->updateParcelState($trunkrsNr, 'CANCELLED');

      $this->order->add_order_note(sprintf(
        /* translators: %s: Trunkrs shipment number */
        __("Trunkrs parcel '%s' cancelled.", 'trunkrs-same-day-delivery-v2'),
        $trunkrsNr
      ));

      // When no active parcels remain, the whole shipment is cancelled:
      // reflect that on the order like cancelShipment() does. Without this,
      // cancelling the (only) parcel via the order-page metabox left the
      // order status and badge untouched.
      $activeParcels = array_filter(
        $this->getParcels(),
        fn($parcel) => ($parcel['state'] ?? '') !== 'CANCELLED'
      );
      if (empty($activeParcels)) {
        $this->markCancelledLocally();
      }

      return true;
    }

    /**
     * Marks the shipment as cancelled locally: shipment meta, the badge state,
     * and the WC order status via the status mapping (with merchant
     * overrides). Used by every cancel path so the admin is consistent
     * without relying on the portal webhook round-trip. Queues the state meta
     * before applyStatusUpdate so it is included in the save that
     * update_status() performs internally.
     */
    private function markCancelledLocally(): void
    {
      $this->isCancelled = true;
      $this->save();

      TRUNKRS_WC_Utils::updateOrderMeta($this->order, '_trunkrs_wc_shipment_state', 'EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER');
      $this->applyStatusUpdate('EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER');
      $this->order->save();
    }

    /**
     * Updates the state of a specific parcel in the _trunkrs_wc_parcels array.
     */
    public function updateParcelState(string $trunkrsNr, string $state): void
    {
      $parcels = $this->getParcels();
      $updated = false;

      foreach ($parcels as &$parcel) {
        if ($parcel['trunkrsNr'] === $trunkrsNr) {
          $parcel['state'] = $state;
          $updated = true;
          break;
        }
      }
      unset($parcel);

      if ($updated) {
        TRUNKRS_WC_Utils::updateOrderMeta($this->order, '_trunkrs_wc_parcels', $parcels);
        $this->order->save();
      }
    }

    /**
     * Saves the metadata details into the database.
     */
    public function save()
    {
      $metaValue = [
        'trunkrsNr' => $this->trunkrsNr,
        'deliveryDate' => $this->deliveryDate,
        'isCanceled' => $this->isCancelled,
        'isAnnounceFailed' => $this->isAnnounceFailed,
      ];

      if (!$this->isAnnounceFailed) {
        $this->setDeliveryDate();
      }

      $this->order->update_meta_data(TRUNKRS_WC_Bootstrapper::DOMAIN, $metaValue);

      // Store trunkrsNr as a flat, indexed meta key so webhook receivers can
      // efficiently look up the order without querying serialised data.
      if (!empty($this->trunkrsNr)) {
        $this->order->update_meta_data('_trunkrs_nr', $this->trunkrsNr);
      }

      // Keep _tr_parcels in sync with the primary shipment state.
      // This handles three cases:
      //   1. Initial announcement (empty list) → initialize.
      //   2. Status update on existing trunkrsNr → update in-place.
      //   3. Re-announcement after cancellation (new trunkrsNr not in list):
      //      if all existing parcels are cancelled, replace the list with the
      //      new shipment; otherwise append (preserves any still-active extras).
      if (!empty($this->trunkrsNr)) {
        $state   = $this->isCancelled ? 'CANCELLED' : ($this->isAnnounceFailed ? 'FAILED' : 'ANNOUNCED');
        $parcels = TRUNKRS_WC_Utils::getOrderMeta($this->order, '_trunkrs_wc_parcels');

        if (empty($parcels) || !is_array($parcels)) {
          $parcels = [[
            'trunkrsNr'    => $this->trunkrsNr,
            'state'        => $state,
            'deliveryDate' => $this->deliveryDate ?? '',
          ]];
        } else {
          $found = false;
          foreach ($parcels as &$parcel) {
            if ($parcel['trunkrsNr'] === $this->trunkrsNr) {
              $parcel['state']        = $state;
              $parcel['deliveryDate'] = $this->deliveryDate ?? '';
              $found = true;
              break;
            }
          }
          unset($parcel);

          if (!$found) {
            // New trunkrsNr — re-announcement. Replace if all previous are
            // cancelled, otherwise append alongside still-active extras.
            $allCancelled = !array_filter($parcels, fn($p) => ($p['state'] ?? '') !== 'CANCELLED');
            $newEntry = [
              'trunkrsNr'    => $this->trunkrsNr,
              'state'        => $state,
              'deliveryDate' => $this->deliveryDate ?? '',
            ];
            $parcels = $allCancelled ? [$newEntry] : [...$parcels, $newEntry];
          }
        }

        TRUNKRS_WC_Utils::updateOrderMeta($this->order, '_trunkrs_wc_parcels', $parcels);
      }

      $this->order->save();
    }
  }
}
