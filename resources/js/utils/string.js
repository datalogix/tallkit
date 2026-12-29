export function parseCommaList(value) {
  if (!value) return []
  if (Array.isArray(value)) return value.filter(Boolean)

  return String(value)
    .split(',')
    .map((v) => v.trim())
    .filter(Boolean)
}

export function escapeHtml(str) {
  if (str == null) return ''

  return String(str).replace(
    /[&<>"']/g,
    (char) =>
      ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      })[char]
  )
}

export function safeUrl(url) {
  if (url === null || url === undefined || String(url).trim() === '') return null

  try {
    const { protocol } = new URL(String(url), window.location.href)

    return protocol === 'http:' || protocol === 'https:' ? String(url) : null
  } catch {
    return null
  }
}

const ucfirst = (value) => {
  const [first = '', ...rest] = value

  return first.toUpperCase() + rest.join('')
}

const escapeRegExp = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')

// Same as Laravel's Translator::makeReplacements(): strtr() tries the longest key at each position, in one pass.
export function format(text, values = {}) {
  if (text == null) return ''

  const replace = {}

  for (const [key, raw] of Object.entries(values ?? {})) {
    const value = raw == null ? '' : String(raw)

    replace[`:${ucfirst(key)}`] = ucfirst(value)
    replace[`:${key.toUpperCase()}`] = value.toUpperCase()
    replace[`:${key}`] = value
  }

  const keys = Object.keys(replace).sort((a, b) => b.length - a.length)

  return keys.length
    ? String(text).replace(new RegExp(keys.map(escapeRegExp).join('|'), 'g'), (match) => replace[match])
    : String(text)
}
