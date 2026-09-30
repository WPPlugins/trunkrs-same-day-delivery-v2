import { createElement } from '@wordpress/element'
import DatePicker from './DatePicker'

/**
 * Block checkout delivery date picker.
 *
 * Registers a WooCommerce Blocks plugin that injects the Trunkrs DatePicker
 * into the `ExperimentalOrderShippingPackages` slot whenever the Trunkrs
 * shipping method is selected.
 *
 * All WC Blocks APIs are accessed via window globals so this file carries
 * zero hard build-time dependencies on @woocommerce/* packages.
 * The `@woocommerce/dependency-extraction-webpack-plugin` (already in the
 * project) maps those globals automatically should they ever be added.
 *
 * Lifecycle:
 *  1. `registerBlockDatePicker()` called at module init (checkout.ts).
 *  2. Checks for WC Blocks API presence — no-ops silently if not available.
 *  3. Calls `wp.plugins.registerPlugin('trunkrs-datepicker', …)`.
 *  4. Inside the plugin render, reads selected shipping rate + country from
 *     the `wc/store/cart` data store via `wp.data.useSelect`.
 *  5. Renders `<DatePicker>` only when a Trunkrs rate is active.
 *  6. On date selection dispatches extension data via `wc/store/checkout`
 *     so PHP can read it in `saveDeliveryDateFromBlocksRequest()`.
 */

interface BlockDatePickerConfig {
  timeslotsUrl: string
  nonce: string
  methodId: string
  nativeEnabled: boolean
  locale: string
}

// Module-level references captured once in registerBlockDatePicker()
// before the plugin render function is ever called.
let _useSelect: ((mapSelect: (select: (store: string) => any) => any) => any) | undefined
let _ExperimentalOrderShippingPackages: any

// ─── Inner component ──────────────────────────────────────────────────────────

function TrunkrsShippingDatePickerFill({
  timeslotsUrl,
  nonce,
  methodId,
}: Omit<BlockDatePickerConfig, 'nativeEnabled' | 'locale'>) {
  // Read selected rate IDs from the cart store.
  // Called unconditionally — hooks must not be conditional.
  const selectedRateIds: string[] = _useSelect!((select) => {
    const packages: any[] = select('wc/store/cart')?.getShippingRates?.() ?? []
    return packages.flatMap((pkg: any) =>
      (pkg.shipping_rates ?? [])
        .filter((r: any) => r.selected)
        .map((r: any) => r.rate_id as string)
    )
  })

  // Read the customer's shipping country from the cart store.
  const country: string = _useSelect!((select) => {
    const cart = select('wc/store/cart')
    return (
      cart?.getCustomerData?.()?.shippingAddress?.country ||
      cart?.getCartData?.()?.shippingAddress?.country ||
      'NL'
    )
  })

  const isTrunkrsSelected =
    Array.isArray(selectedRateIds) &&
    selectedRateIds.some((id) => id.startsWith(methodId))

  const handleSelect = (date: string, timeslotId: number) => {
    try {
      const checkoutDispatch = (window as any).wp?.data?.dispatch('wc/store/checkout')
      const setter =
        checkoutDispatch?.setExtensionData ??
        checkoutDispatch?.__experimentalUpdateCheckoutExtensionData
      setter?.('trunkrs', { timeslot_id: timeslotId, delivery_date: date })
    } catch (_) {
      // Dispatch API unavailable — no-op.
    }
  }

  // Always return the Fill wrapper so the slot subscription is maintained.
  // Only render the DatePicker inside it when Trunkrs is selected.
  return createElement(
    _ExperimentalOrderShippingPackages,
    {},
    isTrunkrsSelected
      ? createElement(DatePicker, {
          timeslotsUrl,
          nonce,
          country,
          onSelect: handleSelect,
        })
      : null
  )
}

// ─── Registration ─────────────────────────────────────────────────────────────

const REGISTER_RETRY_MS = 200
const REGISTER_MAX_ATTEMPTS = 50

export function registerBlockDatePicker(config: BlockDatePickerConfig): void {
  if (!config.nativeEnabled) return

  const tryRegister = (): boolean => {
    const w = window as any
    // checkout.js can be enqueued more than once; register the plugin only once.
    if (w.__trunkrsDatepickerRegistered) return true

    const registerPlugin = w.wp?.plugins?.registerPlugin as Function | undefined
    const ExperimentalOrderShippingPackages = w.wc?.blocksCheckout?.ExperimentalOrderShippingPackages
    const useSelect = w.wp?.data?.useSelect as Function | undefined

    if (!registerPlugin || !ExperimentalOrderShippingPackages || !useSelect) return false

    // Capture into module-level vars before first render.
    _useSelect = useSelect as typeof _useSelect
    _ExperimentalOrderShippingPackages = ExperimentalOrderShippingPackages

    registerPlugin('trunkrs-datepicker', {
      render: () =>
        createElement(TrunkrsShippingDatePickerFill, {
          timeslotsUrl: config.timeslotsUrl,
          nonce: config.nonce,
          methodId: config.methodId,
        }),
      scope: 'woocommerce-checkout',
    })
    w.__trunkrsDatepickerRegistered = true
    return true
  }

  if (tryRegister()) return

  // Our script can run before WooCommerce Blocks has loaded its packages
  // (WooCommerce 11 loads them later). Retry until they are available; on
  // classic checkout they never appear and the retries simply stop.
  let attempts = 0
  const timer = setInterval(() => {
    if (tryRegister() || ++attempts >= REGISTER_MAX_ATTEMPTS) clearInterval(timer)
  }, REGISTER_RETRY_MS)
}
