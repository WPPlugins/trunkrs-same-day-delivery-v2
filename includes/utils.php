<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_Utils')) {
  class TRUNKRS_WC_Utils
  {
    private static $rootUrl = null;

    /**
     * Order meta keys that used the short "_tr_" prefix up to the pre-release
     * builds (and "_tr_delivery_date_ts" in v1). Existing orders still carry the
     * legacy key, so reads fall back to it and writes remove it.
     */
    public const LEGACY_META_KEYS = [
      '_trunkrs_wc_delivery_date_ts' => '_tr_delivery_date_ts',
      '_trunkrs_wc_timeslot_id'      => '_tr_timeslot_id',
      '_trunkrs_wc_service_level'    => '_tr_service_level',
      '_trunkrs_wc_shipment_state'   => '_tr_shipment_state',
      '_trunkrs_wc_parcels'          => '_tr_parcels',
      '_trunkrs_wc_manual_announce'  => '_tr_manual_announce',
    ];

    /**
     * Value of the products in a cart package, including VAT. Shipping is not
     * included. Free shipping thresholds are set as the shopper sees prices,
     * so the VAT must count.
     *
     * @param array $contents     $package['contents'] from WooCommerce.
     * @param bool  $afterDiscount Subtract coupon discounts (line_total) or not (line_subtotal).
     */
    public static function cartContentsValue(array $contents, bool $afterDiscount): float
    {
      $value = 0.0;
      foreach ($contents as $line) {
        $value += $afterDiscount
          ? (float) ($line['line_total'] ?? 0) + (float) ($line['line_tax'] ?? 0)
          : (float) ($line['line_subtotal'] ?? 0) + (float) ($line['line_subtotal_tax'] ?? 0);
      }

      return round($value, 2);
    }

    /**
     * Value of the products on an order, including VAT. Shipping is not included.
     *
     * @param WC_Order $order
     * @param bool     $afterDiscount Subtract coupon discounts or not.
     */
    public static function orderItemsValue($order, bool $afterDiscount): float
    {
      $value = 0.0;
      foreach ($order->get_items() as $item) {
        $value += $afterDiscount
          ? (float) $item->get_total() + (float) $item->get_total_tax()
          : (float) $item->get_subtotal() + (float) $item->get_subtotal_tax();
      }

      return round($value, 2);
    }

    /**
     * Reads a single order meta value, falling back to its legacy key.
     *
     * @param WC_Data $object Order (or other WC data object).
     * @return mixed '' when neither key is set.
     */
    public static function getOrderMeta($object, string $key)
    {
      $value = $object->get_meta($key, true);
      if (($value === '' || $value === null) && isset(self::LEGACY_META_KEYS[$key])) {
        $value = $object->get_meta(self::LEGACY_META_KEYS[$key], true);
      }

      return $value;
    }

    /**
     * Writes an order meta value under its current key and drops the legacy key.
     * The caller saves the object.
     *
     * @param WC_Data $object
     */
    public static function updateOrderMeta($object, string $key, $value): void
    {
      $object->update_meta_data($key, $value);
      if (isset(self::LEGACY_META_KEYS[$key])) {
        $object->delete_meta_data(self::LEGACY_META_KEYS[$key]);
      }
    }

    /**
     * Deletes an order meta value under both its current and its legacy key.
     *
     * @param WC_Data $object
     */
    public static function deleteOrderMeta($object, string $key): void
    {
      $object->delete_meta_data($key);
      if (isset(self::LEGACY_META_KEYS[$key])) {
        $object->delete_meta_data(self::LEGACY_META_KEYS[$key]);
      }
    }

    /**
     * Finds and entry in an array based on the specified predicate.
     * @param array $array The array to find the entry in.
     * @param callable $predicate The predicate for finding the right element.
     * @return mixed|null
     */
    /**
     * Normalizes a postal code the way the portal validates it: NL "2011 ab"
     * becomes "2011AB" (WooCommerce stores NL codes with a space).
     */
    public static function normalizePostalCode(string $postalCode): string
    {
      return strtoupper(preg_replace('/\s+/', '', $postalCode));
    }

    /**
     * Splits a WooCommerce address into street and house number, as the portal's
     * recipient update needs them separately. Handles "Street 12a" in line 1 and
     * a house number typed into line 2 (common in NL checkouts).
     *
     * @return array{street: string, houseNumber: string}|null
     */
    public static function splitStreetAndHouseNumber(string $line1, string $line2 = ''): ?array
    {
      $line1 = trim($line1);
      $line2 = trim($line2);

      // House number = the trailing number block, e.g. 12, 12a, 12 A, 12-3, 63RD.
      if (preg_match('/^(.+?)[\s,]+(\d+\s*[A-Za-z]{0,4}(?:[-\/]\w+)?)$/u', $line1, $m)) {
        $number = trim($m[2] . ($line2 !== '' ? ' ' . $line2 : ''));
        return ['street' => trim($m[1]), 'houseNumber' => $number];
      }

      if ($line1 !== '' && preg_match('/^\d/', $line2)) {
        return ['street' => $line1, 'houseNumber' => $line2];
      }

      return null;
    }

    /**
     * Picks the most restrictive service level: frozen beats food beats plain
     * same-day. A mixed order must ship under the level its most demanding item
     * needs. Unknown or empty values are ignored.
     *
     * @param array<int, string|null> $levels
     * @return string|null The strictest level, or null when none is valid.
     */
    public static function strictestServiceLevel(array $levels): ?string
    {
      $priority = ['SAME_DAY' => 0, 'SAME_DAY_FOOD' => 1, 'SAME_DAY_FROZEN_FOOD' => 2];
      $strictest = null;

      foreach ($levels as $level) {
        if (!is_string($level) || !isset($priority[$level])) {
          continue;
        }
        if ($strictest === null || $priority[$level] > $priority[$strictest]) {
          $strictest = $level;
        }
      }

      return $strictest;
    }

    public static function findInArray(array $array, callable $predicate)
    {
      foreach ($array as $entry)
        if ($predicate($entry))
          return $entry;

      return null;
    }

    /**
     * Find the first value in the iterable.
     * @param $iterable The iterable to evaluate.
     * @return mixed|null The first value.
     */
    public static function firstInIterable($iterable)
    {
      foreach ($iterable as $entry)
        return $entry;

      return null;
    }

    /**
     * Builds a human-readable shipment contents description from order line
     * items. The portal requires description.description for non-NL (BE)
     * recipients, so this must never return an empty string.
     *
     * @param array  $items    List of ['name' => string, 'quantity' => int] entries.
     * @param string $fallback Used when the items yield an empty description.
     * @return string
     */
    public static function buildContentsDescription(array $items, string $fallback): string
    {
      $names = [];
      foreach ($items as $item) {
        $name = trim((string) ($item['name'] ?? ''));
        if ($name === '') continue;

        $quantity = (int) ($item['quantity'] ?? 1);
        $names[]  = $quantity > 1 ? $quantity . '× ' . $name : $name;
      }

      $description = implode(', ', $names);
      if (mb_strlen($description) > 255) {
        $description = mb_substr($description, 0, 254) . '…';
      }

      return $description === '' ? $fallback : $description;
    }

    /**
     * Returns a safe redirect target for the WooCommerce orders screen after a
     * bulk action.
     *
     * WooCommerce hands the `handle_bulk_actions-*` filter a base URL derived
     * from wp_get_referer(). On some stores (older WC without a REQUEST_URI
     * fallback, referer stripped by security/proxy layers such as LiteSpeed)
     * that base arrives as an empty string. Appending query args to an empty
     * base with add_query_arg() produces a path-less "?..." URL, which the
     * browser resolves against /wp-admin/admin.php — dropping page=wc-orders and
     * rendering a blank admin page. This guard rebuilds a real orders-screen URL
     * so the post-bulk notice (and its label-download button) always renders.
     *
     * @param string $redirectUrl The base URL WooCommerce passed to the filter.
     * @return string A redirect URL that always resolves to the orders screen.
     */
    public static function safeOrdersRedirect(string $redirectUrl): string
    {
      // A real absolute/relative URL that carries a path: keep it untouched.
      if ($redirectUrl !== '' && $redirectUrl[0] !== '?' && $redirectUrl[0] !== '#') {
        return $redirectUrl;
      }

      // Fall back to the referer when it is itself a proper path.
      $referer = wp_get_referer();
      if (is_string($referer) && $referer !== '' && $referer[0] !== '?' && $referer[0] !== '#') {
        return $referer;
      }

      // Last resort: point straight at the orders list for the active screen.
      // Read-only screen check, no state change.
      // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      $isHpos = isset($_REQUEST['page']) && sanitize_key(wp_unslash($_REQUEST['page'])) === 'wc-orders';
      return $isHpos
        ? admin_url('admin.php?page=wc-orders')
        : admin_url('edit.php?post_type=shop_order');
    }

    /**
     * Retrieves the base url for assets.
     * @return string The base url for assets.
     */
    public static function getBaseUrl()
    {
      if (is_null(self::$rootUrl)) {
        $pathParts = explode('/', rtrim(dirname(__FILE__), '/'));
        array_pop($pathParts);
        self::$rootUrl = implode('/', $pathParts) . '/something.php';
      }

      return plugins_url('/build', self::$rootUrl);
    }

    /**
     * Creates a full asset path for use in HTML.
     * @param $filePath string The path to the file.
     * @return string The full path for the file.
     */
    public static function createAssetUrl($filePath)
    {
      if (is_null(self::$rootUrl)) {
        $pathParts = explode('/', rtrim(dirname(__FILE__), '/'));
        array_pop($pathParts);
        self::$rootUrl = implode('/', $pathParts) . '/something.php';
      }

      return plugins_url(
        '/build/' . ltrim($filePath, '/'),
        self::$rootUrl
      );
    }

    /**
     * Parses the ISO 8601 date string into DateTime object.
     * @param $dateString string The ISO-8601 date string.
     * @return DateTime The parsed ISO-8601 date time value.
     */
    public static function parse8601($dateString): ?DateTime
    {
      if (empty($dateString)) {
        return null;
      }

      $result = DateTime::createFromFormat('Y-m-d\TH:i:s.v\Z', $dateString)
        ?: DateTime::createFromFormat('Y-m-d\TH:i:sP', $dateString)
        ?: DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $dateString);

      if (!$result) {
        return null;
      }

      $result->setTimezone(new DateTimeZone('Europe/Amsterdam'));

      return $result;
    }

    /**
     * Parses the ISO 8601 date only string into DateTime object.
     * @param $dateString string The ISO-8601 date string.
     * @return DateTime|null The parsed ISO-8601 date time value, or null on failure.
     */
    public static function parse8601Date($dateString): ?DateTime
    {
      if (empty($dateString)) {
        return null;
      }

      // Parse the bare date as midnight in Amsterdam. The '!' prefix resets all
      // time fields to 00:00:00 (without it, createFromFormat fills them with the
      // current clock), and passing the Amsterdam timezone directly avoids the
      // UTC->Amsterdam conversion that otherwise rolls the date forward a day
      // between midnight and ~02:00 local time (WordPress forces UTC as the PHP
      // default timezone).
      $result = DateTime::createFromFormat(
        '!Y-m-d',
        $dateString,
        new DateTimeZone('Europe/Amsterdam')
      );

      if (!$result) {
        return null;
      }

      return $result;
    }

    public static function format8601Date($date): string
    {
      return $date->format('Y-m-d');
    }

    /**
     * Gets the metadata value from the shipping item.
     * @param mixed $shippingItem The WC_Order_Item_Shipping item to find the metadata within.
     * @param string $key The metadata item key to find.
     * @return mixed|null
     */
    public static function getMetaDataValue($shippingItem, string $key)
    {
      $metaItem = self::findInArray($shippingItem->get_meta_data(), function ($metaItem) use ($key) {
        return $metaItem->get_data()['key'] === $key;
      });

      if (is_null($metaItem))
        return null;

      return $metaItem->get_data()['value'];
    }

    /**
     * Picks the delivery date to announce. Dates the customer chose win over
     * the date of the slot behind the selected shipping rate.
     *
     * @param string|null $nativeDate     From the Trunkrs datepicker or the `trunkrs_delivery_date` filter.
     * @param string|null $thirdPartyDate From a third-party datepicker (Tyche/YITH).
     * @param string|null $rateDate       From the slot behind the chosen shipping rate.
     * @return string|null Y-m-d, or null to let the portal pick the next slot.
     */
    public static function pickDeliveryDate(?string $nativeDate, ?string $thirdPartyDate, ?string $rateDate): ?string
    {
      foreach ([$nativeDate, $thirdPartyDate, $rateDate] as $date) {
        if (!empty($date)) return $date;
      }
      return null;
    }

    /**
     * Delivery date chosen in a third-party datepicker plugin (Tyche Order
     * Delivery Date, YITH Delivery Date), as Y-m-d. Timestamps are converted
     * to Europe/Amsterdam first: Tyche stores midnight in the shop timezone,
     * so taking the UTC day would shift the date back one day for NL shops.
     *
     * @param mixed $order The WC_Order (or compatible) instance.
     * @return string|null The chosen delivery date (Y-m-d) or null.
     */
    public static function getThirdPartyDeliveryDate($order): ?string
    {
      $tychePrefix = '_orddd';
      $tychePostfix = 'timestamp';

      $tycheMeta = self::findInArray(
        $order->get_meta_data(),
        function ($metaItem) use ($tychePrefix, $tychePostfix) {
          $data = $metaItem->get_data();
          $startsWithPrefix = substr($data['key'], 0, strlen($tychePrefix)) === $tychePrefix;
          $endsWithPostfix = substr($data['key'], -strlen($tychePostfix)) === $tychePostfix;

          return $startsWithPrefix && $endsWithPostfix;
        }
      );

      if (!is_null($tycheMeta)) {
        $value = $tycheMeta->get_data()['value'];
        if (is_numeric($value)) {
          $parsed = new DateTime('@' . (int) $value);
          $parsed->setTimezone(new DateTimeZone('Europe/Amsterdam'));
          return $parsed->format('Y-m-d');
        }
      }

      $yithDate = $order->get_meta('ywcdd_order_delivery_date');
      if (!empty($yithDate)) {
        $parsed = DateTime::createFromFormat('Y-m-d', $yithDate);
        if ($parsed !== false) {
          return $parsed->format('Y-m-d');
        }
      }

      return null;
    }
  }
}

