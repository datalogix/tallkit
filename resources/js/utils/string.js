export function parseCommaList(value) {
  if (!value) return []
  if (Array.isArray(value)) return value.filter(Boolean)

  return String(value)
    .split(',')
    .map((v) => v.trim())
    .filter(Boolean)
}

export function escapeHtml(str) {
  if (str == null) return str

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

export function format(text, values = {}) {
  if (text == null) return text

  return String(text).replace(/:([\w-]+)/g, (match, key) =>
    Object.hasOwn(values, key) && values[key] != null ? String(values[key]) : match
  )
}
