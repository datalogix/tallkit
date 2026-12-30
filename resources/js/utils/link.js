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

// PHP's rawurldecode()/urldecode(): a % without two hex digits after it stays as it is.
function decode(text, plus = false) {
  const bytes = []
  const raw = plus ? text.replace(/\+/g, ' ') : text

  for (let i = 0; i < raw.length; i++) {
    if (raw[i] === '%' && /^[0-9a-f]{2}$/i.test(raw.slice(i + 1, i + 3))) {
      bytes.push(parseInt(raw.slice(i + 1, i + 3), 16))
      i += 2
    } else {
      bytes.push(...new TextEncoder().encode(raw[i]))
    }
  }

  return new TextDecoder().decode(new Uint8Array(bytes))
}

function trimPath(path) {
  return decode(path).replace(/^\/+|\/+$/g, '') || '/'
}

const isList = (value) => typeof value === 'object' && value !== null

function nextIndex(list) {
  const indexes = Object.keys(list).filter((key) => /^(0|[1-9]\d*)$/.test(key))

  return String(indexes.length ? Math.max(...indexes.map(Number)) + 1 : 0)
}

// PHP's parse_str(): bracket keys nest, [] appends, a later value replaces an earlier one, and spaces and dots in the
// name before the first bracket become _.
function parseQuery(query) {
  const result = Object.create(null)

  for (const pair of query.split('&')) {
    const at = pair.indexOf('=')
    let name = decode(at < 0 ? pair : pair.slice(0, at), true).replace(/^ +/, '')
    const value = decode(at < 0 ? '' : pair.slice(at + 1), true)
    const open = name.indexOf('[')
    const keys = []

    if (open < 0 || !name.includes(']', open)) {
      keys.push(name.replace(/[ .[]/g, '_'))
    } else {
      keys.push(name.slice(0, open).replace(/[ .]/g, '_'))
      name = name.slice(open)

      // What follows a closed bracket other than another bracket is dropped, as an unclosed last one.
      while (name.startsWith('[') && name.includes(']')) {
        const close = name.indexOf(']')

        keys.push(name.slice(1, close))
        name = name.slice(close + 1)
      }
    }

    if (keys[0] === '') continue

    let target = result

    keys.forEach((key, index) => {
      if (key === '' && index > 0) key = nextIndex(target)
      if (index === keys.length - 1) {
        target[key] = value
        return
      }
      if (!isList(target[key])) target[key] = Object.create(null)
      target = target[key]
    })
  }

  return result
}

const NUMERIC = /^[ \t\n\r\v\f]*[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?[ \t\n\r\v\f]*$/

// PHP's == between the arrays parse_str() gives: the same keys, numeric strings compared as numbers.
function looselyEqual(a, b) {
  if (isList(a) !== isList(b)) return false
  if (!isList(a)) return a === b || (NUMERIC.test(a) && NUMERIC.test(b) && Number(a) === Number(b))

  const keys = Object.keys(a)

  return keys.length === Object.keys(b).length && keys.every((key) => key in b && looselyEqual(a[key], b[key]))
}

// As PHP's parse_url(): the path and query of the href as written, relative paths taken from the root.
function hrefParts(href, actual) {
  if (/^([a-z][a-z0-9+.-]*:)?\/\//i.test(href)) {
    const url = new URL(href, actual)

    return { hostname: url.hostname, path: url.pathname, query: url.search.slice(1) }
  }

  const [, path, query = ''] = href.match(/^(?:[a-z][a-z0-9+.-]*:)?([^?#]*)(?:\?([^#]*))?/i)

  return { hostname: null, path, query }
}

// Mirrors TALLKit::isCurrentHref(): the href's path or a page under it (only its own with exact, always for /),
// and every key of the href's query string with the same value in the current URL.
export function isCurrentHref(href, exact = false, query = true, current = window.location.href) {
  if (!href || href.startsWith('#')) return false

  let wanted, actual

  try {
    actual = new URL(current)
    wanted = hrefParts(href, actual)
  } catch {
    return false
  }

  if (wanted.hostname !== null && wanted.hostname.toLowerCase() !== actual.hostname.toLowerCase()) return false
  if (wanted.path === '' && wanted.hostname === null) return false

  const path = trimPath(wanted.path)
  const now = trimPath(actual.pathname)

  if (!(now === path || (!exact && path !== '/' && now.startsWith(`${path}/`)))) return false

  if (query === false) return true

  const actualValues = parseQuery(actual.search.slice(1))

  return Object.entries(parseQuery(wanted.query)).every(([key, value]) =>
    isList(value)
      ? looselyEqual(value, actualValues[key] ?? null)
      : !isList(actualValues[key] ?? []) && actualValues[key] === value
  )
}
