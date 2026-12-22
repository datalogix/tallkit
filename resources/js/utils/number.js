import { resolveLocale } from './locale'

export function toNumber(value, fallback = null) {
  const parsed = Number.parseFloat(value)

  return Number.isFinite(parsed) ? parsed : fallback
}

export function clamp(value, min, max) {
  return Math.max(min, Math.min(value, max))
}

export function formatNumber(value, options = {}) {
  return new Intl.NumberFormat(resolveLocale(), options).format(value)
}

// The same format as TALLKit::formatElapsed(): hours, minutes and seconds, 01:23:45.
export function formatElapsed(total) {
  const seconds = Math.max(0, Math.floor(toNumber(total, 0)))
  const pad = (value) => String(value).padStart(2, '0')

  return `${pad(Math.floor(seconds / 3600))}:${pad(Math.floor((seconds % 3600) / 60))}:${pad(seconds % 60)}`
}
