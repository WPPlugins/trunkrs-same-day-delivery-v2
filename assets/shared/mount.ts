import * as wpElement from '@wordpress/element'

// React 18+ replaced render()/unmountComponentAtNode() with createRoot(); they
// are removed in React 19. @wordpress/element exposes createRoot since WP 6.2,
// so fall back to the legacy API on older WordPress versions.

interface Root {
  render(node: unknown): void
  unmount(): void
}

const element = wpElement as any
const roots = new WeakMap<Element, Root>()

export function mount(container: Element, node: unknown): void {
  if (typeof element.createRoot !== 'function') {
    element.render(node, container)
    return
  }

  let root = roots.get(container)
  if (!root) {
    root = element.createRoot(container) as Root
    roots.set(container, root)
  }
  root.render(node)
}

export function unmount(container: Element): void {
  const root = roots.get(container)
  if (root) {
    root.unmount()
    roots.delete(container)
    return
  }

  if (typeof element.createRoot !== 'function') {
    element.unmountComponentAtNode?.(container)
  }
}
