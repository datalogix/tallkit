// Internal: an array of the non-empty, trimmed items of "a, b"; an array is kept, without its empty items.
export function parseCommaList(value) {
  if (!value) return []
  if (Array.isArray(value)) return value.filter(Boolean)

  return String(value)
    .split(',')
    .map((v) => v.trim())
    .filter(Boolean)
}

// Internal: text with & < > " ' escaped for HTML; null and undefined are returned as they are.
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

// Internal: lowercase ASCII words joined by hyphens, accents removed and other characters dropped; an empty value
// (null, '') is returned as it is.
export function slug(str) {
  return (
    str &&
    str
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9\s-]/gi, '')
      .trim()
      .replace(/\s+/g, '-')
      .toLowerCase()
  )
}

// Internal: url when it is http(s) or relative (resolved against the page), else null, as TALLKit::safeUrl(): for a
// URL the script puts in an src or href.
export function safeUrl(url) {
  if (url === null || url === undefined || String(url).trim() === '') return null

  try {
    const { protocol } = new URL(String(url), window.location.href)

    return protocol === 'http:' || protocol === 'https:' ? String(url) : null
  } catch {
    return null
  }
}

// Fills the :placeholders of a translated text in one pass; a value is inserted as written ($& and the like stay as they are).
export function format(text, values = {}) {
  if (text == null) return text

  return String(text).replace(/:([\w-]+)/g, (match, key) =>
    Object.hasOwn(values, key) && values[key] != null ? String(values[key]) : match
  )
}
