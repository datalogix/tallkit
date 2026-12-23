import { isApplePlatform } from './shortcut'

export function followLink(el, newTab = false) {
  if (!el?.href) return

  if (newTab || el.target === '_blank') {
    window.open(el.href, '_blank', 'noopener')
    return
  }

  window.location.assign(el.href)
}

export function linkTarget(e, apple = isApplePlatform()) {
  if (e.button !== 0 || (apple && e.ctrlKey)) return null

  return e.ctrlKey || e.metaKey || e.shiftKey ? '_blank' : '_self'
}
