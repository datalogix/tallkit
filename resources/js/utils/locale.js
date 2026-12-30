import { scriptOptions } from './script-options'

const canonicals = new Map()

export function canonicalLocale(locale) {
  try {
    return Intl.getCanonicalLocales(String(locale).replaceAll('_', '-'))[0] ?? null
  } catch {
    return null
  }
}

// Intl takes any well-formed tag (jp) and writes it in the browser's language: one it has no data for is skipped.
function canonical(locale) {
  if (!canonicals.has(locale)) {
    const tag = canonicalLocale(locale)

    canonicals.set(locale, tag && Intl.NumberFormat.supportedLocalesOf(tag).length ? tag : null)
  }

  return canonicals.get(locale)
}

// The script tag's locale first: the one PHP wrote the page's numbers and dates in, which <html lang> may not be.
export function resolveLocale(locale = null) {
  const page = scriptOptions().locale

  return (
    (locale && canonical(locale)) ||
    (page && canonical(page)) ||
    (typeof document !== 'undefined' && document.documentElement.lang && canonical(document.documentElement.lang)) ||
    (typeof navigator !== 'undefined' && navigator.language && canonical(navigator.language)) ||
    'en-US'
  )
}
