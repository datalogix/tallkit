import { resolveLocale } from './locale'

export function toNumber(value, fallback = null) {
  const parsed = Number.parseFloat(value)

  return Number.isFinite(parsed) ? parsed : fallback
}

export function clamp(value, min, max) {
  return Math.max(min, Math.min(value, max))
}

export function configuredNumberSeparators() {
  const dataset = globalThis.document?.querySelector?.(
    'script[data-decimal-separator], script[data-thousands-separator]'
  )?.dataset

  return { decimal: dataset?.decimalSeparator ?? null, thousands: dataset?.thousandsSeparator ?? null }
}

export function numberSeparators(locale = resolveLocale()) {
  const { decimal, thousands } = configuredNumberSeparators()
  const own = localeSeparators(locale)

  return { decimal: decimal ?? own.decimal, thousands: thousands ?? own.thousands }
}

const numberFormatters = new Map()

export function numberFormatter(locale, options = {}) {
  const key = `${locale ?? ''}|${JSON.stringify(options)}`

  if (!numberFormatters.has(key)) numberFormatters.set(key, new Intl.NumberFormat(locale ?? undefined, options))

  return numberFormatters.get(key)
}

const separators = new Map()

function localeSeparators(locale) {
  if (!separators.has(locale)) {
    const parts = numberFormatter(locale).formatToParts(1000.1)

    separators.set(locale, {
      decimal: parts.find((part) => part.type === 'decimal')?.value ?? '.',
      thousands: parts.find((part) => part.type === 'group')?.value ?? ','
    })
  }

  return separators.get(locale)
}

export function formatNumber(value, options = {}) {
  const format = numberFormatter(resolveLocale(), options)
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

export function formatElapsed(total) {
  const seconds = Math.max(0, Math.floor(toNumber(total, 0)))
  const pad = (value) => String(value).padStart(2, '0')

  return `${pad(Math.floor(seconds / 3600))}:${pad(Math.floor((seconds % 3600) / 60))}:${pad(seconds % 60)}`
}
