// Copies a text to the clipboard. navigator.clipboard exists only in secure contexts (HTTPS,
// localhost): elsewhere a hidden textarea and execCommand('copy') do it. `anchor` is where the
// textarea goes (inside an open dialog the copy only works from within it); focus is given back after.
// Resolves to whether the text was copied.
export async function copyText(value, anchor) {
  const text = String(value)

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(text)

      return true
    }
  } catch {}

  const active = document.activeElement
  const area = document.createElement('textarea')
  area.value = text
  area.setAttribute('readonly', '')
  area.setAttribute('aria-hidden', 'true')
  area.tabIndex = -1
  Object.assign(area.style, { position: 'fixed', top: '0', left: '0', opacity: '0', pointerEvents: 'none' })
  ;(anchor?.parentElement ?? document.body).appendChild(area)
  area.focus({ preventScroll: true })
  area.select()
  area.setSelectionRange(0, text.length)

  try {
    return document.execCommand('copy')
  } catch {
    return false
  } finally {
    area.remove()
    active?.focus?.({ preventScroll: true })
  }
}
