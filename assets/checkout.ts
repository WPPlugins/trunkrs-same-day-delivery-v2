import { createElement } from '@wordpress/element'
import DatePicker from './checkout/DatePicker'
import { registerBlockDatePicker } from './checkout/BlockDatePicker'
import { registerBlockShippingLabels } from './checkout/BlockShippingLabels'
import { setLocale } from './shared/i18n'
import { mount, unmount } from './shared/mount'

import './checkout.scss'

// ─── Config resolution ────────────────────────────────────────────────────────
//
// Config is injected by PHP via wp_localize_script as window.trunkrsCheckout on
// checkout pages (classic and block). On the cart page it is absent: only the
// block label rewriter runs there, using window.trunkrsLogoUrl.

interface CheckoutConfig {
  timeslotsUrl: string
  nonce: string
  fieldKey: string
  timeslotFieldKey: string
  methodId: string
  nativeEnabled: boolean
  logoUrl: string
  locale: string
}

const config: CheckoutConfig | null =
  ((window as any).trunkrsCheckout as CheckoutConfig | undefined) ?? null

if (config) {
  setLocale(config.locale)
}

// ─── Block checkout ───────────────────────────────────────────────────────────
//
// Register the slot/fill datepicker for the WooCommerce block checkout.
// This is a no-op when the WC Blocks API is not present (classic checkout).

registerBlockShippingLabels(config?.logoUrl)

if (config) {
  registerBlockDatePicker({
    timeslotsUrl:  config.timeslotsUrl,
    nonce:         config.nonce,
    methodId:      config.methodId,
    nativeEnabled: config.nativeEnabled,
    locale:        config.locale,
  })
}

// ─── Classic checkout helpers ─────────────────────────────────────────────────

function getSelectedShippingMethod(): string | null {
  const checked = document.querySelector<HTMLInputElement>(
    'input[name^="shipping_method"]:checked'
  )
  return checked ? checked.value : null
}

function isTrunkrsSelected(): boolean {
  if (!config) return false
  const method = getSelectedShippingMethod()
  return method !== null && method.startsWith(config.methodId)
}

function getCountry(): string {
  return (
    (document.querySelector<HTMLSelectElement>('#shipping_country') ??
      document.querySelector<HTMLSelectElement>('#billing_country'))?.value ?? 'NL'
  )
}

// ─── Hidden fields ────────────────────────────────────────────────────────────

function ensureHiddenField(): HTMLInputElement {
  let field = document.getElementById('trunkrs-date-field') as HTMLInputElement | null
  if (!field) {
    field = document.createElement('input')
    field.type = 'hidden'
    field.id = 'trunkrs-date-field'
    field.name = config!.fieldKey
    document.querySelector('form.checkout')?.appendChild(field)
  }
  return field
}

function ensureTimeslotField(): HTMLInputElement {
  let field = document.getElementById('trunkrs-timeslot-field') as HTMLInputElement | null
  if (!field) {
    field = document.createElement('input')
    field.type = 'hidden'
    field.id = 'trunkrs-timeslot-field'
    field.name = config!.timeslotFieldKey
    document.querySelector('form.checkout')?.appendChild(field)
  }
  return field
}

// ─── Mount / unmount ──────────────────────────────────────────────────────────

function getOrCreateContainer(shippingInput: HTMLInputElement): HTMLElement | null {
  const li = shippingInput.closest('li')
  if (!li) return null

  let container = li.querySelector<HTMLElement>('.trunkrs-datepicker-root')
  if (!container) {
    container = document.createElement('div')
    container.className = 'trunkrs-datepicker-root'
    li.appendChild(container)
  }
  return container
}

function mountDatepicker(): void {
  if (!config?.nativeEnabled) return

  // Find all Trunkrs shipping option inputs (same-day, next-day, …)
  const trunkrsInputs = Array.from(
    document.querySelectorAll<HTMLInputElement>('input[name^="shipping_method"]')
  ).filter((el) => el.value.startsWith(config!.methodId))

  if (trunkrsInputs.length === 0) return

  const dateField     = ensureHiddenField()
  const timeslotField = ensureTimeslotField()

  trunkrsInputs.forEach((input) => {
    const container = getOrCreateContainer(input)
    if (!container) return

    if (!input.checked) {
      // This specific Trunkrs option is not currently selected — unmount any picker.
      unmount(container)
      return
    }

    mount(
      container,
      createElement(DatePicker, {
        timeslotsUrl: config!.timeslotsUrl,
        nonce: config!.nonce,
        country: getCountry(),
        onSelect: (date: string, timeslotId: number) => {
          // Classic checkout: set hidden form fields.
          dateField.value     = date
          timeslotField.value = String(timeslotId)

          // Block checkout: pass data through the WooCommerce Store API extension.
          try {
            const wpData = (window as any).wp?.data
            if (wpData) {
              const dispatch = wpData.dispatch('wc/store/checkout') as Record<string, Function> | undefined
              const setter   = dispatch?.setExtensionData ?? dispatch?.__experimentalUpdateCheckoutExtensionData
              setter?.('trunkrs', { timeslot_id: timeslotId, delivery_date: date })
            }
          } catch (_) {
            // wp.data not available — classic checkout only.
          }
        },
      })
    )
  })
}

function teardownDatepicker(): void {
  document.querySelectorAll<HTMLElement>('.trunkrs-datepicker-root').forEach((el) => {
    unmount(el)
  })
}

// ─── Classic event wiring ─────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', mountDatepicker)

// WooCommerce fires updated_checkout via jQuery's .trigger(), which does NOT
// dispatch native DOM events — so addEventListener won't catch it. Use jQuery.
declare const jQuery: ((el: Element) => { on(event: string, handler: () => void): void }) | undefined
if (typeof jQuery !== 'undefined') {
  jQuery(document.body).on('updated_checkout', mountDatepicker)
}

// When the customer switches shipping methods, re-evaluate visibility.
document.body.addEventListener('change', (e) => {
  const target = e.target as HTMLElement
  if (target.matches('input[name^="shipping_method"]')) {
    teardownDatepicker()
    mountDatepicker()
  }
})

// When the country selector changes, re-fetch available dates.
document.body.addEventListener('change', (e) => {
  const target = e.target as HTMLElement
  if (target.matches('#shipping_country, #billing_country')) {
    teardownDatepicker()
    mountDatepicker()
  }
})
