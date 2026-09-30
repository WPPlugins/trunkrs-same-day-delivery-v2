/**
 * Trunkrs block-cart shipping rate label renderer.
 *
 * WooCommerce Blocks strips all HTML from shipping rate labels and renders
 * them as plain text. To achieve structured multi-line labels we embed a
 * pipe-separated string in the PHP label ("Trunkrs|ma 23 mrt|description")
 * and use multiple strategies to find and replace those labels in the DOM
 * with formatted HTML as soon as React has rendered them.
 */

const SEPARATOR = ' – '

// Matches a price-only label segment, e.g. "€ 8,95", "8,95 €", or "€ 8,95 (incl. btw)".
// Classic checkout embeds the price as the label's final en-dash segment
// (renderLabel() appends " – € 8,95"); block checkout keeps the price in a
// separate secondary-label element instead.
const PRICE_SEGMENT = /^([€$£¥]\s?[\d.,]+|[\d.,]+\s?[€$£¥])(\s\(.*\))?$/

function escapeHtml(text: string): string {
  const div = document.createElement('div')
  div.appendChild(document.createTextNode(text))
  return div.innerHTML
}

function resolveLogoUrl(fallback: string): string {
  // Prefer the value injected server-side via wp_add_inline_script (always reliable).
  const injected = (window as any).trunkrsLogoUrl as string | undefined
  return injected || fallback
}

function getTextColor(): string {
  const injected = (window as any).trunkrsTextColor as string | undefined
  return injected || '#555555'
}

function getUseBigText(): boolean {
  // Prefer the value injected server-side (always available, same pattern as trunkrsLogoUrl).
  const injected = (window as any).trunkrsUseBigText
  return typeof injected === 'boolean' ? injected : true
}

function rewriteElement(el: HTMLElement, logoUrl: string, useBigText: boolean, textColor: string): void {
  // <option> elements in classic WC <select> dropdowns don't render HTML — the
  // browser strips all tags and concatenates text, which would produce labels
  // like "Trunkrsvoor 00:00 besteld, morgen geleverd!€9,95" with no separators.
  if (el.tagName === 'OPTION') return

  // The WC Blocks secondary-label (price) may be a SIBLING of our target element
  // (inside a shared label-group container) or a CHILD, depending on WC version.
  // Search both locations, then hide it so we can re-render it ourselves.
  const siblingPriceEl =
    el.parentElement?.querySelector<HTMLElement>('[class*="secondary-label"],[class*="__price"]') ??
    el.querySelector<HTMLElement>('[class*="secondary-label"],[class*="__price"]')
  const priceText = siblingPriceEl?.textContent?.trim() ?? ''
  if (siblingPriceEl) siblingPriceEl.style.display = 'none'

  // Also strip any price child elements from the clone before reading text,
  // so the price doesn't get concatenated into parts[2] (the description).
  const clone = el.cloneNode(true) as HTMLElement
  clone.querySelectorAll('[class*="secondary-label"],[class*="__price"]').forEach((n) => n.remove())
  const raw = clone.textContent?.trim() ?? ''
  if (!raw.includes(SEPARATOR)) return  // already transformed or not a Trunkrs label

  const parts = raw.split(SEPARATOR)
  if (parts.length < 2) return

  // Pop a trailing price segment (classic checkout) so it renders as its own
  // always-visible line instead of occupying the description slot — which is
  // hidden when "big checkout text" is off, making the price disappear.
  let embeddedPrice = ''
  if (parts.length >= 2 && PRICE_SEGMENT.test(parts[parts.length - 1].trim())) {
    embeddedPrice = (parts.pop() as string).trim()
    if (parts.length < 2) parts.push('')
  }

  const [title, date, description] = parts
  const priceLine = priceText || embeddedPrice

  const logoHtml = logoUrl
    ? `<img src="${escapeHtml(logoUrl)}" alt="Trunkrs" style="height:18px;width:18px;flex-shrink:0;">`
    : ''

  // Wrap everything in a column flex container so items always stack vertically,
  // regardless of whether the parent label element uses row-flex (block checkout)
  // or block layout (cart block). <br> tags don't work inside flex rows.
  el.innerHTML =
    `<span style="display:flex;flex-direction:column;gap:2px;">` +
      `<span style="display:flex;align-items:center;gap:6px;font-weight:700;">${logoHtml}${escapeHtml(title.trim())}</span>` +
      (date?.trim() ? `<span>${escapeHtml(date.trim())}</span>` : '') +
      (useBigText && description?.trim()
        ? `<span style="color:${textColor};font-size:.85em">${escapeHtml(description.trim())}</span>`
        : '') +
      (priceLine ? `<span style="color:${textColor};font-size:.85em">${escapeHtml(priceLine)}</span>` : '') +
    `</span>`
}

const PRODUCT_LINE_SELECTOR =
  '.wc-block-components-order-summary-item, .wc-block-cart-items, .wc-block-components-product-name'

function applyTrunkrsLabels(logoUrlFallback: string): void {
  const logoUrl = resolveLogoUrl(logoUrlFallback)
  const useBigText = getUseBigText()
  const textColor = getTextColor()

  // Shipping method selection list (radio labels in cart and checkout shipping step).
  document
    .querySelectorAll<HTMLElement>('.wc-block-components-radio-control__label')
    .forEach((el) => rewriteElement(el, logoUrl, useBigText, textColor))

  // Order summary / totals area (checkout sidebar and any other WC Blocks location).
  // WC Blocks can render the selected rate label using different element types and
  // class names depending on the WC version, so we walk all text nodes directly.
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT)
  const toRewrite: HTMLElement[] = []
  let node: Node | null
  while ((node = walker.nextNode())) {
    const text = (node as Text).data.trim()
    if (text.startsWith('Trunkrs') && text.includes(SEPARATOR)) {
      const parent = (node as Text).parentElement
      // Skip cart line items: a product name can also start with "Trunkrs – ".
      if (
        parent &&
        parent.children.length === 0 &&
        parent.tagName !== 'OPTION' &&
        !parent.closest(PRODUCT_LINE_SELECTOR)
      ) {
        toRewrite.push(parent)
      }
    }
  }
  toRewrite.forEach((el) => rewriteElement(el, logoUrl, useBigText, textColor))
}

export function registerBlockShippingLabels(logoUrl = ''): void {
  // Strategy 1: MutationObserver — picks up React renders as they happen.
  const observer = new MutationObserver(() => applyTrunkrsLabels(logoUrl))

  const startObserving = () => {
    observer.observe(document.body, { childList: true, subtree: true })
    applyTrunkrsLabels(logoUrl)
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startObserving)
  } else {
    startObserving()
  }

  // Strategy 2: Poll for 10 seconds after full page load, in case React
  // hydration races ahead of or behind the observer setup.
  window.addEventListener('load', () => {
    applyTrunkrsLabels(logoUrl)
    let ticks = 0
    const interval = setInterval(() => {
      applyTrunkrsLabels(logoUrl)
      if (++ticks >= 20) clearInterval(interval)  // stop after ~10s
    }, 500)
  })
}
