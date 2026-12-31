import { canonicalLocale, resolveLocale } from './locale'
import weekInfo from './week-info.json'
import { scriptOptions } from './script-options'

// Intl.DateTimeFormat by locale and options, made once each (making one costs many times what formatting does).
const dateTimeFormatters = new Map()

export function dateTimeFormatter(locale, options = {}, fallbackOptions = options) {
  const key = `${locale ?? ''}|${JSON.stringify(options)}`

  if (!dateTimeFormatters.has(key)) {
    let formatter

    try {
      formatter = new Intl.DateTimeFormat(locale ?? undefined, options)
    } catch (error) {
      if (fallbackOptions === null) throw error

      formatter = new Intl.DateTimeFormat(undefined, fallbackOptions)
    }

    dateTimeFormatters.set(key, formatter)
  }

  return dateTimeFormatters.get(key)
}

export function padDatePart(n) {
  return String(n).padStart(2, '0')
}

export function formatIsoDate(date) {
  return `${String(date.getFullYear()).padStart(4, '0')}-${padDatePart(date.getMonth() + 1)}-${padDatePart(date.getDate())}`
}

function inAppTimeZone(value) {
  const text = String(value ?? '').trim()

  if (!/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}.*(z|[+-]\d{2}:?\d{2})$/i.test(text)) return text

  const timeZone = scriptOptions().timezone

  if (!timeZone) return text

  const date = new Date(text.replace(' ', 'T').replace(/(\.\d{3})\d+/, '$1'))

  if (Number.isNaN(date.getTime())) return text

  let parts

  try {
    parts = Object.fromEntries(
      dateTimeFormatter(
        'en-CA',
        {
          timeZone,
          year: 'numeric',
          month: '2-digit',
          day: '2-digit',
          hour: '2-digit',
          minute: '2-digit',
          hourCycle: 'h23'
        },
        null
      )
        .formatToParts(date)
        .map((part) => [part.type, part.value])
    )
  } catch {
    return text
  }

  return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`
}

export function normalizeIsoDate(value) {
  const match = /^(\d{4})-(\d{2})-(\d{2})(?:$|[T\s])/.exec(inAppTimeZone(value))

  if (!match) return null

  const [, y, m, d] = match.map(Number)
  const date = new Date(y, m - 1, d)

  if (date.getFullYear() !== y || date.getMonth() !== m - 1 || date.getDate() !== d) return null

  return `${match[1]}-${match[2]}-${match[3]}`
}

export function parseIsoDate(iso) {
  iso = normalizeIsoDate(iso)

  if (!iso) return null

  const [y, m, d] = iso.split('-').map(Number)

  return new Date(y, m - 1, d)
}

export function startOfMonth(date) {
  return new Date(date.getFullYear(), date.getMonth(), 1)
}

export function addMonths(date, n) {
  return new Date(date.getFullYear(), date.getMonth() + n, 1)
}

export function endOfMonth(date) {
  return new Date(date.getFullYear(), date.getMonth() + 1, 0)
}

export function startOfWeek(date, startDay = 0) {
  const offset = (date.getDay() - startDay + 7) % 7

  return new Date(date.getFullYear(), date.getMonth(), date.getDate() - offset)
}

export function addDays(iso, n) {
  const date = parseIsoDate(iso)
  date.setDate(date.getDate() + n)

  return formatIsoDate(date)
}

export function isSameMonth(a, b) {
  return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth()
}

export function diffDays(isoA, isoB) {
  return Math.round((parseIsoDate(isoB) - parseIsoDate(isoA)) / 86400000)
}

export function isoWeekNumber(date) {
  const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()))
  const dayNum = d.getUTCDay() || 7
  d.setUTCDate(d.getUTCDate() + 4 - dayNum)

  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1))

  return Math.ceil(((d - yearStart) / 86400000 + 1) / 7)
}

// One table for PHP and JS (scripts/week-info.mjs): browsers disagree on week data, and Firefox has none.
export function localeFirstDayOfWeek(locale = null) {
  const [language, ...subtags] = ((locale && canonicalLocale(locale)) || resolveLocale()).split('-')
  const region = subtags.find(
    (subtag, index) => /^([a-z]{2}|\d{3})$/i.test(subtag) && !subtags.slice(0, index).some((part) => part.length === 1)
  )

  return region ? (weekInfo.regions[region.toUpperCase()] ?? 1) : (weekInfo.languages[language.toLowerCase()] ?? 1)
}

const EDITABLE_DATE = {
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  calendar: 'gregory',
  numberingSystem: 'latn'
}

const dateOrders = new Map()

function localeDateOrder(locale) {
  if (dateOrders.has(locale)) return dateOrders.get(locale)

  let order = ['month', 'day', 'year']

  try {
    const types = dateTimeFormatter(locale, EDITABLE_DATE, null)
      .formatToParts(new Date(2000, 0, 2))
      .filter((part) => ['day', 'month', 'year'].includes(part.type))
      .map((part) => part.type)

    if (types.length === 3) order = types
  } catch {}

  dateOrders.set(locale, order)

  return order
}

export function formatTypedDate(iso, locale) {
  const date = parseIsoDate(iso)
  if (!date) return ''

  return dateTimeFormatter(locale, EDITABLE_DATE).format(date)
}

// The typing mask as letters, in the locale's order and separators: "mm/dd/yyyy", "dd/mm/aaaa" in pt.
export function typedDatePattern(locale, { day = 'dd', month = 'mm', year = 'yyyy' } = {}) {
  const letters = { day, month, year }

  return dateTimeFormatter(locale, EDITABLE_DATE)
    .formatToParts(new Date(2000, 0, 2))
    .map((part) => letters[part.type] ?? part.value)
    .join('')
}

export function parseTypedDate(text, locale) {
  if (!text) return null

  const digits = String(text).match(/\d+/g)
  if (!digits || digits.length < 3) return null

  const order = /^\s*\d{4}\D/.test(String(text)) ? ['year', 'month', 'day'] : localeDateOrder(locale)
  const values = {}

  order.forEach((type, index) => {
    values[type] = digits[index]
  })

  if (!values.day || !values.month || !values.year) return null

  const day = Number(values.day)
  const month = Number(values.month)
  let year = Number(values.year)

  if (values.year.length === 2) {
    year += year < 70 ? 2000 : 1900
  }

  const date = new Date(year, month - 1, day)

  if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
    return null
  }

  return formatIsoDate(date)
}

export function timeToMinutes(hhmm) {
  const [h, m] = hhmm.split(':').map(Number)

  return h * 60 + m
}

export function parseTypedTime(token) {
  let text = inAppTimeZone(token).toLowerCase().replace(/\./g, '')

  if (!text) return null

  const dateTime = /^\d{4}-\d{2}-\d{2}[t ](.+)$/.exec(text)
  if (dateTime) text = dateTime[1].replace(/(z|[+-]\d{2}:?\d{2})$/, '')

  const match =
    /^(\d{1,2}):(\d{2})(?::\d{2}(?:\d+)?)?\s*(am|pm)?$/.exec(text) ??
    /^(\d{1,2})h(\d{2})?$/.exec(text) ??
    /^(\d{1,2})(\d{2})\s*(am|pm)?$/.exec(text) ??
    /^(\d{1,2})()\s*(am|pm)$/.exec(text)

  if (!match) return null

  let h = Number(match[1])
  const m = Number(match[2] || 0)
  const meridiem = match[3]

  if (meridiem) {
    if (h < 1 || h > 12) return null
    if (meridiem === 'pm' && h < 12) h += 12
    if (meridiem === 'am' && h === 12) h = 0
  }

  if (h > 23 || m > 59) return null

  return `${padDatePart(h)}:${padDatePart(m)}`
}

const RELATIVE_UNITS = [
  ['year', 31557600],
  ['month', 2629800],
  ['week', 604800],
  ['day', 86400],
  ['hour', 3600],
  ['minute', 60],
  ['second', 1]
]

// The largest whole unit, as Carbon's diffForHumans() picks it; seconds > 0 is in the past.
export function relativeTimeParts(seconds) {
  const whole = Math.trunc(seconds)
  const size = Math.abs(whole)
  const [unit, length] = RELATIVE_UNITS.find(([, length]) => size >= length) ?? ['second', 1]
  const value = Math.floor(size / length)

  return { unit, value: whole < 0 ? value : -value || 0 }
}

const relativeFormatters = new Map()

export function formatRelativeTime(seconds, locale = null) {
  const { unit, value } = relativeTimeParts(seconds)
  const tag = resolveLocale(locale)
  const numeric = value === 0 ? 'auto' : 'always'
  const key = `${tag}|${numeric}`

  if (!relativeFormatters.has(key)) relativeFormatters.set(key, new Intl.RelativeTimeFormat(tag, { numeric }))

  return relativeFormatters.get(key).format(value, unit)
}
