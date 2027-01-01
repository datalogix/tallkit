import { dataKey } from './naming'

export const FOCUSABLE = [
  'a[href]',
  'area[href]',
  'button:not(:disabled)',
  'input:not(:disabled):not([type="hidden"])',
  'select:not(:disabled)',
  'textarea:not(:disabled)',
  'summary',
  '[tabindex]',
  '[contenteditable]:not([contenteditable="false"])'
]
  .map((selector) => `${selector}:not([tabindex="-1"])`)
  .join(',')

export function isRendered(el) {
  return el.getClientRects().length > 0
}

export function focusTargetOutside(el, { backward = false } = {}) {
  const candidates = Array.from((el.closest('dialog:modal') ?? document).querySelectorAll(FOCUSABLE)).filter(
    (node) => !el.contains(node) && !node.closest('[hidden], [inert]') && isRendered(node)
  )
  const following = () => candidates.find((node) => el.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING)
  const preceding = () =>
    candidates.findLast((node) => el.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_PRECEDING)

  return (backward ? (preceding() ?? following()) : (following() ?? preceding())) ?? null
}

// A block that scrolls sideways (code) is reached with the keyboard to scroll it: focusable and named only while it
// overflows. Returns the cleanup of the resize listener that checks it again.
export function watchScrollRegion(el, label) {
  if (!el) return () => {}

  const mark = () => {
    const scrolls = el.scrollWidth > el.clientWidth
    const own = el.hasAttribute(dataKey('scroll-region'))

    if (scrolls && !own && !el.hasAttribute('tabindex')) {
      el.setAttribute('tabindex', '0')
      el.setAttribute('role', 'region')
      el.setAttribute('aria-label', label)
      el.setAttribute(dataKey('scroll-region'), '')
    } else if (!scrolls && own) {
      ;['tabindex', 'role', 'aria-label', dataKey('scroll-region')].forEach((name) => el.removeAttribute(name))
    }
  }

  mark()
  window.addEventListener('resize', mark)

  return () => window.removeEventListener('resize', mark)
}
