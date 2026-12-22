function canonical(locale) {
  try {
    return Intl.getCanonicalLocales(String(locale).replaceAll('_', '-'))[0] ?? null
  } catch {
    return null
  }
}

// A BCP 47 locale, as TALLKit::resolveLocale(): the one given (pt_BR is pt-BR), else the page's lang, else the
// browser's, else en-US; an invalid one is skipped.
export function resolveLocale(locale = null) {
  return (
    (locale && canonical(locale)) ||
    (typeof document !== 'undefined' && document.documentElement.lang && canonical(document.documentElement.lang)) ||
    (typeof navigator !== 'undefined' && navigator.language && canonical(navigator.language)) ||
    'en-US'
  )
}
