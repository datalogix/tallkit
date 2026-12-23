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
