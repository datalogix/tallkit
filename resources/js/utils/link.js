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

function trimPath(path) {
  return decodeURIComponent(path).replace(/^\/+|\/+$/g, '') || '/'
}

function queryValues(params) {
  const values = {}

  // As PHP's parse_str: a repeated key keeps its last value unless it ends in [].
  for (const [key, value] of params) values[key] = key.endsWith(']') ? [...(values[key] ?? []), value] : [value]

  return values
}

// Mirrors TALLKit::isCurrentHref(): the href's path or a page under it (only its own with exact, always for /),
// and every key of the href's query string with the same value in the current URL.
export function isCurrentHref(href, exact = false, query = true, current = window.location.href) {
  if (!href || href.startsWith('#')) return false

  let wanted, actual

  try {
    actual = new URL(current)
    wanted = new URL(href, actual)
  } catch {
    return false
  }

  if (wanted.host.toLowerCase() !== actual.host.toLowerCase()) return false

  const path = trimPath(wanted.pathname)
  const now = trimPath(actual.pathname)

  if (!(now === path || (!exact && path !== '/' && now.startsWith(`${path}/`)))) return false

  if (query === false) return true

  const actualValues = queryValues(actual.searchParams)

  return Object.entries(queryValues(wanted.searchParams)).every(
    ([key, values]) => (actualValues[key] ?? []).join('\u0000') === values.join('\u0000')
  )
}
