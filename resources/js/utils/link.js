import { isApplePlatform } from './shortcut'

// Follows a link the way a real click would, for links clicked by script, which a synthetic click does not follow:
// a new tab for target="_blank" or newTab, a page load otherwise.
export function followLink(el, newTab = false) {
  if (!el?.href) return

  if (newTab || el.target === '_blank') {
    window.open(el.href, '_blank', 'noopener')
    return
  }

  window.location.assign(el.href)
}

// Where a mouse press asks a link to open: null for no link at all (another button, or Ctrl+click, the context menu
// on Apple), '_blank' with Ctrl, Cmd or Shift, '_self' for a plain press.
export function linkTarget(e, apple = isApplePlatform()) {
  if (e.button !== 0 || (apple && e.ctrlKey)) return null

  return e.ctrlKey || e.metaKey || e.shiftKey ? '_blank' : '_self'
}
