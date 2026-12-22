import { clamp, toNumber } from './number'

// Internal: a duration in milliseconds, as TALLKit::toMilliseconds() reads it: a number or "500ms" is milliseconds,
// "1.5s" seconds; the number at the start counts ("10m" is 10), and below zero is 0. fallback when there is no
// number (null, true, "soon").
export function toMilliseconds(value, fallback = 0) {
  const parsed = toNumber(value)

  if (parsed === null) return fallback

  return Math.max(/\d\s*s$/i.test(String(value).trim()) ? parsed * 1000 : parsed, 0)
}

// Internal: setTimeout() with a delay toMilliseconds() reads, defaultMilliseconds when it has no number.
export function startTimeout(callback, milliseconds, defaultMilliseconds = 500) {
  return setTimeout(callback, toMilliseconds(milliseconds, defaultMilliseconds))
}

// Internal: setInterval() with a delay toMilliseconds() reads, defaultMilliseconds when it has no number.
export function startInterval(callback, milliseconds, defaultMilliseconds = 500) {
  return setInterval(callback, toMilliseconds(milliseconds, defaultMilliseconds))
}

// Internal: callback called delay ms after the last call, with its arguments; .cancel() drops a pending call.
export function debounce(callback, delay = 300) {
  let timeout

  const debounced = (...args) => {
    clearTimeout(timeout)
    timeout = setTimeout(() => callback(...args), delay)
  }

  debounced.cancel = () => clearTimeout(timeout)

  return debounced
}

// Internal: how long a toast or alert stays so its text can be read, by its length and lines: 3 to 9 seconds.
export function readingDuration(title = '', message = '') {
  const text = `${title} ${message}`.trim()

  const min = 3000
  const max = 9000
  const base = 1000

  const weightedLength = (title?.length ?? 0) * 1.2 + (message?.length ?? 0) * 1.6

  const readingSpeed = 16

  let time = base + (weightedLength / readingSpeed) * 1000

  const lines = text.split('\n').length
  time += lines * 300

  return clamp(time, min, max)
}
