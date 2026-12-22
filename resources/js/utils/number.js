import { resolveLocale } from './locale'

// Internal: the number at the start of value, as parseFloat() reads it ("10px" is 10), or fallback when there is none
// or it is not finite.
export function toNumber(value, fallback = null) {
  const parsed = Number.parseFloat(value)

  return Number.isFinite(parsed) ? parsed : fallback
}

// Internal: value kept between min and max.
export function clamp(value, min, max) {
  return Math.max(min, Math.min(value, max))
}

// tallkit.number's separators, from the script tag (data-decimal-separator, data-thousands-separator): null where the
// app leaves them to the locale. TALLKit::numberSeparators() in PHP reads the same config.
export function configuredNumberSeparators() {
  const dataset = globalThis.document?.querySelector?.(
    'script[data-decimal-separator], script[data-thousands-separator]'
  )?.dataset

  return { decimal: dataset?.decimalSeparator ?? null, thousands: dataset?.thousandsSeparator ?? null }
}

// The decimal and the thousands separator of the page's locale, replaced by tallkit.number's where set, as
// TALLKit::numberSeparators() returns them.
export function numberSeparators(locale = resolveLocale()) {
  const { decimal, thousands } = configuredNumberSeparators()
  const own = localeSeparators(locale)

  return { decimal: decimal ?? own.decimal, thousands: thousands ?? own.thousands }
}

// The locale's own separators: made once per locale.
const separators = new Map()

function localeSeparators(locale) {
  if (!separators.has(locale)) {
    const parts = new Intl.NumberFormat(locale).formatToParts(1000.1)

    separators.set(locale, {
      decimal: parts.find((part) => part.type === 'decimal')?.value ?? '.',
      thousands: parts.find((part) => part.type === 'group')?.value ?? ','
    })
  }

  return separators.get(locale)
}

// A number in the page's locale, with tallkit.number's separators where set: as TALLKit::formatNumber() writes it.
export function formatNumber(value, options = {}) {
  const format = new Intl.NumberFormat(resolveLocale(), options)
  const { decimal, thousands } = configuredNumberSeparators()

  if (decimal === null && thousands === null) return format.format(value)

  return format
    .formatToParts(value)
    .map((part) =>
      part.type === 'decimal' && decimal !== null
        ? decimal
        : part.type === 'group' && thousands !== null
          ? thousands
          : part.value
    )
    .join('')
}

// The same format as TALLKit::formatElapsed(): hours, minutes and seconds, 01:23:45.
export function formatElapsed(total) {
  const seconds = Math.max(0, Math.floor(toNumber(total, 0)))
  const pad = (value) => String(value).padStart(2, '0')

  return `${pad(Math.floor(seconds / 3600))}:${pad(Math.floor((seconds % 3600) / 60))}:${pad(seconds % 60)}`
}
