import { resolveLocale } from './locale'
import { scriptOptions } from './script-options'

export function toNumber(value, fallback = null) {
  const parsed = Number.parseFloat(value)

  return Number.isFinite(parsed) ? parsed : fallback
}

export function clamp(value, min, max) {
  return Math.max(min, Math.min(value, max))
}

function decimalPlaces(value) {
  const [, fraction = '', exponent = '0'] = /^-?\d*(?:\.(\d+))?(?:e([+-]?\d+))?$/i.exec(String(value)) ?? []

  return Math.max(0, fraction.length - Number(exponent))
}

// Steps from the nearest multiple of step counted from min (or 0), as a native number input does.
export function stepNumber(value, { step = 1, min = null, max = null, direction = 1, times = 1 } = {}) {
  const size = toNumber(step) > 0 ? toNumber(step) : 1
  const low = toNumber(min, -Infinity)
  const high = toNumber(max, Infinity)
  const base = Number.isFinite(low) ? low : 0
  const current = toNumber(value, 0)
  const position = (current - base) / size
  const rounded = Math.round(position)
  const aligned = Math.abs(position - rounded) < 1e-9
  const count =
    direction > 0
      ? (aligned ? rounded : Math.floor(position)) + times
      : (aligned ? rounded : Math.ceil(position)) - times
  const places = Math.max(decimalPlaces(size), decimalPlaces(base))

  return clamp(Number((base + count * size).toFixed(places)), low, high)
}

function configuredNumberSeparators() {
  const { decimalSeparator, thousandsSeparator } = scriptOptions()

  return { decimal: decimalSeparator, thousands: thousandsSeparator }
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
