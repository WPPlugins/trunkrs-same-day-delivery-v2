<?php

if (!defined('ABSPATH')) {
  exit;
}

function trunkrs_wc_create_shipping_method_class()
{
  if (!class_exists('TRUNKRS_WC_ShippingMethod')) {
    class TRUNKRS_WC_ShippingMethod extends WC_Shipping_Method
    {
      public const DELIVERY_DATE_KEY = 'deliveryDate';
      public const CUT_OFF_TIME_KEY = 'cutOffTime';
      public const TIMESLOT_ID_KEY  = 'timeslotId';
      public const WINDOW_OPEN_KEY  = 'deliveryWindowOpen';
      public const WINDOW_CLOSE_KEY = 'deliveryWindowClose';

      private static function getRateType(string $deliveryDate): string
      {
        $todayString = wp_date('Y-m-d', null, new DateTimeZone('Europe/Amsterdam'));
        return $todayString === $deliveryDate ? 'same' : 'next';
      }

      public static function renderLabel($label, $method)
      {
        $isTrunkrs = substr($method->id, 0, strlen(TRUNKRS_WC_Bootstrapper::DOMAIN)) === TRUNKRS_WC_Bootstrapper::DOMAIN;
        if (!$isTrunkrs) {
          return $label;
        }

        $base = $method->get_label();

        // Normalise $label to plain UTF-8 before extracting the price suffix.
        // WC may HTML-encode the label (e.g. &ndash; instead of –) or wrap the
        // price in wc_price() spans, both of which shift byte positions so that
        // substr($label, strlen($base)) lands in the wrong place.
        $plainLabel = html_entity_decode(wp_strip_all_tags($label), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $suffix     = substr($plainLabel, strlen($base));

        // Only rewrite when WooCommerce appended its standard ': price' suffix.
        if (!str_starts_with($suffix, ': ')) {
          return $label;
        }

        // Use the plain-text price (no wc_price() HTML) so <option> text renders cleanly.
        $priceSuffix = ' – ' . trim(substr($suffix, 2));

        // The stored label is "Trunkrs – {date} – {description}" (en-dash separated,
        // three segments). For the classic <select> dropdown the date segment is
        // redundant whenever the description already embeds date context (e.g. via
        // custom checkout text with {{orderDay}}/{{deliveryDay}} placeholders, or
        // the built-in "Order before … to receive …" phrasing). Collapse to
        // "title – description – price" so the date is never shown twice.
        // When description is empty, fall back to the date segment.
        $parts = explode(' – ', $base, 3);
        if (count($parts) === 3) {
          [$title, $date, $description] = $parts;
          $middle = trim($description) !== '' ? $description : trim($date);
          return $title . ' – ' . $middle . $priceSuffix;
        }

        return $base . $priceSuffix;
      }

      public function __construct(int $instance_id = 0)
      {
        $this->id          = TRUNKRS_WC_Bootstrapper::DOMAIN;
        $this->instance_id = absint($instance_id);

        $this->method_title       = __('Trunkrs Same-day', 'trunkrs-same-day-delivery-v2');
        $this->method_description = __('Trunkrs same and next day delivery.', 'trunkrs-same-day-delivery-v2');

        $this->supports = ['shipping-zones'];
        $this->enabled  = 'yes';

        $this->init();

        $this->title = $this->get_option('title', __('Trunkrs', 'trunkrs-same-day-delivery-v2'));
      }

      public function init()
      {
        $this->init_form_fields();
        $this->init_settings();

        add_action(
          'woocommerce_update_options_shipping_' . $this->id,
          [$this, 'process_admin_options']
        );
      }

      /**
       * The cost (and, for VAT-inclusive portal prices, the taxes) to pass to add_rate().
       *
       * Portal prices are excluding VAT by default and WooCommerce adds VAT on
       * top. When the merchant marks them as including VAT, the VAT is taken
       * out here and passed explicitly, so the shopper pays exactly the portal
       * price. A VAT-exempt customer then pays the price without VAT, as with
       * VAT-inclusive product prices.
       */
      private function costArgs(float $price): array
      {
        if (!TRUNKRS_WC_Settings::isPortalPriceInclVat() || !wc_tax_enabled() || $price <= 0) {
          return ['cost' => $price];
        }

        $taxRates = WC_Tax::get_shipping_tax_rates();
        if (empty($taxRates)) {
          return ['cost' => $price];
        }

        $includedTaxes = WC_Tax::calc_inclusive_tax($price, $taxRates);
        $cost          = $price - array_sum($includedTaxes);

        return [
          'cost'  => $cost,
          'taxes' => $this->is_taxable() ? $includedTaxes : false,
        ];
      }

      public function init_form_fields()
      {
        $this->form_fields = [
          'title' => [
            'title'   => __('Method title', 'trunkrs-same-day-delivery-v2'),
            'type'    => 'text',
            'default' => __('Trunkrs', 'trunkrs-same-day-delivery-v2'),
          ],
        ];
      }

      /**
       * This function is used to calculate the shipping cost. Within this function we can check for weights, dimensions and other parameters.
       *
       * @access public
       * @param mixed $package
       * @return void
       */
      public function calculate_shipping($package = [])
      {
        if (!TRUNKRS_WC_Settings::isConfigured()) {
          return;
        }

        // When "show in cart" is disabled, skip rate calculation outside checkout.
        // is_checkout() returns true on the checkout page and during checkout AJAX.
        if (!TRUNKRS_WC_Settings::isShowInCart() && !is_checkout()) {
          return;
        }

        // "All orders are Trunkrs" mode handles announcement separately in orders.php,
        // so there is no need to show the Trunkrs shipping option at checkout.
        // The rule engine, however, only controls which orders get *announced* — the
        // Trunkrs option should still be visible so customers can select it normally.
        if (TRUNKRS_WC_Settings::getUseAllOrdersAreTrunkrsActions()) {
          return;
        }

        $country    = $package['destination']['country'] ?: 'NL';
        $postalCode = $package['destination']['postcode'] ?? '';

        // Portal pricing brackets are in euros including VAT, as the shopper sees
        // prices. contents_cost would be excluding VAT. No rounding: the portal
        // compares to the cent, and rounding up could cross a threshold.
        // Service-area validation is handled server-side by the portal's getShippingRates().
        $orderValue = TRUNKRS_WC_Utils::cartContentsValue(
          $package['contents'] ?? [],
          TRUNKRS_WC_Settings::isOrderValueAfterDiscount()
        );

        $rateResponse    = TRUNKRS_WC_Api::getShippingRates($country, $orderValue, $postalCode);
        $integrationMeta = $rateResponse['integration'] ?? null;
        $rates           = $rateResponse['rates'] ?? [];

        if (empty($rates)) {
          return;
        }

        // Cross-reference portal rates against the microservices timeslots to
        // filter out dates the schedule does not actually service (e.g. Saturdays
        // that are enabled in the portal schedule but not in the delivery calendar).
        // Only apply the filter when timeslots are available — if the call fails we
        // leave $rates untouched so checkout still works.
        $timeslots  = TRUNKRS_WC_Api::getTimeslots($country);
        $validDates = !empty($timeslots)
          ? array_flip(array_column($timeslots, 'date'))
          : [];

        if (!empty($validDates)) {
          $filtered = array_values(array_filter($rates, fn($r) => isset($validDates[$r['deliveryDate']])));
          // Only apply the filter if it leaves at least one rate — if every
          // portal date is absent from the microservices calendar (e.g. a
          // temporary sync lag), fall back to the unfiltered portal rates so
          // checkout still works.
          if (!empty($filtered)) {
            $rates = $filtered;
          }
        }

        if (empty($rates)) {
          return;
        }

        // Honour portal "Show for products not in stock" setting.
        // When isStockTracked is true and all cart items are out of stock, hide Trunkrs.
        if ($integrationMeta && !empty($integrationMeta['isStockTracked'])) {
          $allOutOfStock = true;
          foreach ($package['contents'] as $item) {
            $product = $item['data'] ?? null;
            if ($product instanceof WC_Product && $product->is_in_stock()) {
              $allOutOfStock = false;
              break;
            }
          }
          if ($allOutOfStock) {
            return;
          }
        }

        // Honour "Max timeslots ahead" setting: keep only the first N available slots.
        // Uses slot count (not calendar days) so weekends/gaps don't cause empty results.
        $maxDaysAhead = TRUNKRS_WC_Settings::getMaxDaysAhead();
        if ($maxDaysAhead > 0) {
          $rates = array_slice($rates, 0, $maxDaysAhead);
        }

        if (empty($rates)) {
          return;
        }

        // Native datepicker mode: add a single "Trunkrs" rate — the customer picks the
        // actual delivery date/timeslot via the React chip picker on the checkout page.
        // This avoids showing the full timeslot list on both cart and checkout.
        if (TRUNKRS_WC_Settings::isNativeDatepickerEnabled()) {
          $first = $rates[0];
          $this->add_rate(array_merge([
            'id'    => $this->id,
            'label' => $this->title,
          ], $this->costArgs((float) $first['price'])));
          return;
        }

        $customText        = TRUNKRS_WC_Settings::getCheckoutText();
        $cutoffOverride    = TRUNKRS_WC_Settings::getCutoffTimeOverride();
        $daySchedule       = TRUNKRS_WC_Settings::getDaySchedule();
        $nowAmsterdam      = new DateTime('now', new DateTimeZone('Europe/Amsterdam'));

        foreach ($rates as $index => $rate) {
          $deliveryDate = $rate['deliveryDate'];
          $timeslotId   = (int) ($rate['timeslotId'] ?? 0);
          $rateId       = $timeslotId > 0
            ? $this->id . '_' . $timeslotId
            : $this->id . '_' . self::getRateType($deliveryDate);

          // Build a plain-text label with delivery context so block cart
          // (which skips the renderLabel filter) shows useful information.
          $label       = $this->title;
          $parsedDate  = TRUNKRS_WC_Utils::parse8601Date($deliveryDate);
          $windowOpen  = TRUNKRS_WC_Utils::parse8601($rate['deliveryWindowOpen'] ?? '');
          $windowClose = TRUNKRS_WC_Utils::parse8601($rate['deliveryWindowClose'] ?? '');
          $announceBefore = TRUNKRS_WC_Utils::parse8601($rate['announceBefore'] ?? '');

          // Skip rates whose announce cutoff has already passed — the portal
          // does not always filter these out itself.
          if ($announceBefore && $announceBefore < $nowAmsterdam) {
            continue;
          }

          if ($parsedDate) {
            // Anchor "today" in Amsterdam — a bare new DateTime('today') uses the
            // PHP default timezone (UTC under WordPress), which shifts the
            // Today/Tomorrow boundary by a day in the early-morning hours.
            $today    = new DateTime('today', new DateTimeZone('Europe/Amsterdam'));
            $diffDays = (int) $today->diff($parsedDate)->format('%R%a');
            $dateDesc = match (true) {
              $diffDays === 0 => __('Today', 'trunkrs-same-day-delivery-v2'),
              $diffDays === 1 => __('Tomorrow', 'trunkrs-same-day-delivery-v2'),
              default         => date_i18n('l j F', $parsedDate->getTimestamp() + $parsedDate->getOffset()),
            };
            // Lowercase variant for use mid-sentence in description strings.
            $dateDescLower = mb_strtolower($dateDesc);

            $cutoffDisplay = !empty($cutoffOverride)
              ? $cutoffOverride
              : ($announceBefore ? date_i18n('H:i', $announceBefore->getTimestamp() + $announceBefore->getOffset()) : '');

            $isFirst = $index === 0;

            // Day name for {{deliveryDay}} placeholder: "morgen", "maandag", etc.
            $deliveryDayName = match (true) {
              $diffDays === 0 => mb_strtolower(__('Today', 'trunkrs-same-day-delivery-v2')),
              $diffDays === 1 => mb_strtolower(__('Tomorrow', 'trunkrs-same-day-delivery-v2')),
              default         => date_i18n('l', $parsedDate->getTimestamp() + $parsedDate->getOffset()),
            };

            // {{orderDay}} = the day by which the customer must order.
            // The portal sets announceBefore to the delivery day itself (e.g. "Thursday 23:59
            // → announce before Thursday ends for Thursday delivery"). Shift back one day so
            // "delivery tomorrow, announce by tomorrow 23:59" shows "order today", not "order tomorrow".
            if ($announceBefore) {
              $todayAmsterdam = new DateTime('today', new DateTimeZone('Europe/Amsterdam'));
              if ($announceBefore->format('Y-m-d') === $parsedDate->format('Y-m-d')) {
                // announceBefore is on the delivery day: back up one day, but not before today.
                $orderDate = (clone $parsedDate)->modify('-1 day');
                if ($orderDate < $todayAmsterdam) {
                  $orderDate = $todayAmsterdam;
                }
              } else {
                $orderDate = $announceBefore;
              }
              $orderDiffDays = (int) $todayAmsterdam->diff($orderDate)->format('%a');
              $orderDayName  = match (true) {
                $orderDiffDays === 0 => mb_strtolower(__('Today', 'trunkrs-same-day-delivery-v2')),
                $orderDiffDays === 1 => mb_strtolower(__('Tomorrow', 'trunkrs-same-day-delivery-v2')),
                default              => date_i18n('l', $orderDate->getTimestamp() + $orderDate->getOffset()),
              };
            } else {
              $orderDayName = mb_strtolower(__('Today', 'trunkrs-same-day-delivery-v2'));
            }

            // Day schedule: if the merchant configured explicit labels for this
            // delivery day-of-week, override the dynamic portal-derived values.
            $isoDay   = (string) gmdate('N', $parsedDate->getTimestamp() + $parsedDate->getOffset());
            $dayEntry = $daySchedule[$isoDay] ?? null;
            if ($dayEntry && !empty($dayEntry['cutoffTime'])) {
              if (!empty($dayEntry['orderDay']))    $orderDayName   = $dayEntry['orderDay'];
              if (!empty($dayEntry['deliveryDay'])) $deliveryDayName = $dayEntry['deliveryDay'];
              $cutoffDisplay = $dayEntry['cutoffTime'];
            }

            if (!empty($customText)) {
              // Merchant-supplied text: supports {{cutOffTime}}, {{deliveryDay}}, {{orderDay}}.
              // Example: "{{orderDay}} voor {{cutOffTime}} besteld, {{deliveryDay}} geleverd!"
              //       → "vandaag voor 23:59 besteld, morgen geleverd!"
              $description = str_replace(
                ['{{cutOffTime}}', '{{deliveryDay}}', '{{orderDay}}'],
                [$cutoffDisplay, $deliveryDayName, $orderDayName],
                $customText
              );
            } elseif ($windowOpen && $windowClose) {
              $windowStr = date_i18n('H:i', $windowOpen->getTimestamp() + $windowOpen->getOffset())
                . '–'
                . date_i18n('H:i', $windowClose->getTimestamp() + $windowClose->getOffset());
              if ($isFirst && $cutoffDisplay) {
                // First available slot: prompt customer to order in time.
                $description = sprintf(
                  /* translators: 1: cutoff time e.g. "10:59", 2: day e.g. "Monday", 3: window e.g. "17:00–22:00" */
                  __('Order before %1$s to receive %2$s %3$s', 'trunkrs-same-day-delivery-v2'),
                  $cutoffDisplay, $dateDescLower, $windowStr
                );
              } else {
                // Later slots: just show the delivery day and window.
                $description = sprintf(
                  /* translators: 1: day e.g. "Tuesday", 2: window e.g. "17:00–22:00" */
                  __('Receive %1$s %2$s', 'trunkrs-same-day-delivery-v2'),
                  $dateDescLower, $windowStr
                );
              }
            } else {
              // No window data — fall back to cutoff-only for first slot.
              $description = ($isFirst && $cutoffDisplay)
                /* translators: %s: order cut-off time, e.g. 10:59 */
                ? sprintf(__('Order before %s', 'trunkrs-same-day-delivery-v2'), $cutoffDisplay)
                : '';
            }

            // En-dash separated: BlockShippingLabels.ts splits on ' – ' and
            // renders structured HTML (title|date|description) in the block cart.
            // renderLabel() collapses this to "title – description" for classic cart.
            $label = 'Trunkrs – ' . $dateDesc . ' – ' . $description;
          }

          $this->add_rate(array_merge($this->costArgs((float) $rate['price']), [
            'id'        => $rateId,
            'label'     => $label,
            'meta_data' => [
              self::CUT_OFF_TIME_KEY  => $rate['announceBefore'],
              self::DELIVERY_DATE_KEY => $deliveryDate,
              self::TIMESLOT_ID_KEY   => $timeslotId,
              self::WINDOW_OPEN_KEY   => $rate['deliveryWindowOpen'] ?? '',
              self::WINDOW_CLOSE_KEY  => $rate['deliveryWindowClose'] ?? '',
            ],
          ]));
        }
      }
    }
  }
}

function trunkrs_wc_add_shipping_method($methods)
{
  $methods[TRUNKRS_WC_Bootstrapper::DOMAIN] = 'TRUNKRS_WC_ShippingMethod';
  return $methods;
}

/**
 * Pre-selects the first Trunkrs rate as the chosen shipping method.
 *
 * WooCommerce only fires this filter when no method is chosen yet, the chosen
 * method is no longer available, or the set of available methods changed. A
 * session flag tracks whether Trunkrs was already present, so an explicit
 * customer choice is respected when the rate set changes for another reason
 * (e.g. Trunkrs timeslot IDs rotating overnight) — Trunkrs only takes over
 * the selection at the moment it (re)appears.
 */
function trunkrs_wc_prefer_chosen_method($default, $rates, $chosenMethod)
{
  if (!TRUNKRS_WC_Settings::isAutoSelectEnabled()) {
    return $default;
  }

  $trunkrsRateId = null;
  foreach ($rates as $rateId => $rate) {
    if (str_starts_with((string) $rateId, TRUNKRS_WC_Bootstrapper::DOMAIN)) {
      $trunkrsRateId = (string) $rateId;
      break;
    }
  }

  $session    = function_exists('WC') && WC()->session ? WC()->session : null;
  $hadTrunkrs = $session ? (bool) $session->get('trunkrs_wc_rates_were_present') : true;
  if ($session) {
    $session->set('trunkrs_wc_rates_were_present', $trunkrsRateId !== null);
  }

  if ($trunkrsRateId === null) {
    return $default;
  }

  // Respect a still-valid customer choice unless Trunkrs just (re)appeared.
  if ($hadTrunkrs && !empty($chosenMethod) && isset($rates[$chosenMethod])) {
    return $default;
  }

  return $trunkrsRateId;
}

add_filter('woocommerce_cart_shipping_method_full_label', 'TRUNKRS_WC_ShippingMethod::renderLabel', 10, 2);
add_filter('woocommerce_shipping_chosen_method', 'trunkrs_wc_prefer_chosen_method', 10, 3);
add_action('woocommerce_shipping_init', 'trunkrs_wc_create_shipping_method_class');
add_filter('woocommerce_shipping_methods', 'trunkrs_wc_add_shipping_method');

// Include plugin settings that affect rate output in the WooCommerce shipping
// package hash. WC caches calculate_shipping() results in the cart session
// keyed by an md5 of the package array — adding our settings here ensures
// the session cache is automatically busted whenever these settings change,
// without requiring the customer to change their cart or address.
add_filter('woocommerce_cart_shipping_packages', function (array $packages): array {
  // Include a 5-minute time window in the hash so WC's global wc_ship_* transient
  // (which is shared across all sessions and not cleared by "Clear customer sessions")
  // never serves shipping rates older than 5 minutes — matching our Trunkrs rate cache TTL.
  $fiveMinWindow = (int) floor(time() / 300);
  $hash = md5(implode('|', [
    TRUNKRS_WC_Settings::isNativeDatepickerEnabled() ? '1' : '0',
    TRUNKRS_WC_Settings::getCheckoutText(),
    TRUNKRS_WC_Settings::getMaxDaysAhead(),
    TRUNKRS_WC_Settings::getCutoffTimeOverride(),
    wp_json_encode(TRUNKRS_WC_Settings::getDaySchedule()),
    $fiveMinWindow,
  ]));
  foreach ($packages as &$package) {
    $package['trunkrs_settings_hash'] = $hash;
  }
  return $packages;
});
