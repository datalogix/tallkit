import { resolveLocale } from './locale'

// Intl.DateTimeFormat by locale and options, made once each (making one costs many times what formatting does). A
// locale or options the browser refuses give the browser's own locale with fallbackOptions.
const dateTimeFormatters = new Map()

// Internal: the shared Intl.DateTimeFormat for a locale (null is the browser's) and options; see above.
export function dateTimeFormatter(locale, options = {}, fallbackOptions = options) {
  const key = `${locale ?? ''}|${JSON.stringify(options)}`

  if (!dateTimeFormatters.has(key)) {
    let formatter

    try {
      formatter = new Intl.DateTimeFormat(locale ?? undefined, options)
    } catch {
      formatter = new Intl.DateTimeFormat(undefined, fallbackOptions)
    }

    dateTimeFormatters.set(key, formatter)
  }

  return dateTimeFormatters.get(key)
}

// Internal: a number as two digits at least: 5 => "05".
export function padDatePart(n) {
  return String(n).padStart(2, '0')
}

// Internal: a Date as "YYYY-MM-DD" in local time (not toISOString(), which is UTC).
export function formatIsoDate(date) {
  return `${String(date.getFullYear()).padStart(4, '0')}-${padDatePart(date.getMonth() + 1)}-${padDatePart(date.getDate())}`
}

function inAppTimeZone(value) {
  const text = String(value ?? '').trim()

  if (!/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}.*(z|[+-]\d{2}:?\d{2})$/i.test(text)) return text

  const timeZone = document.querySelector('script[data-timezone]')?.dataset.timezone

  if (!timeZone) return text

  const date = new Date(text.replace(' ', 'T').replace(/(\.\d{3})\d+/, '$1'))

  if (Number.isNaN(date.getTime())) return text

  let parts

  try {
    parts = Object.fromEntries(
      new Intl.DateTimeFormat('en-CA', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23'
      })
        .formatToParts(date)
        .map((part) => [part.type, part.value])
    )
  } catch {
    return text
  }

  return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`
}

// Internal: the "YYYY-MM-DD" a value starts with, or null when it has none or it is not a real day (2024-02-30).
// A date-time with an offset is moved first to the app's timezone (data-timezone on the script tag), as PHP shows it.
export function normalizeIsoDate(value) {
  const match = /^(\d{4})-(\d{2})-(\d{2})(?:$|[T\s])/.exec(inAppTimeZone(value))

  if (!match) return null

  const [, y, m, d] = match.map(Number)
  const date = new Date(y, m - 1, d)

  if (date.getFullYear() !== y || date.getMonth() !== m - 1 || date.getDate() !== d) return null

  return `${match[1]}-${match[2]}-${match[3]}`
}

// Internal: a local Date at midnight from what normalizeIsoDate() reads, or null.
export function parseIsoDate(iso) {
  iso = normalizeIsoDate(iso)

  if (!iso) return null

  const [y, m, d] = iso.split('-').map(Number)

  return new Date(y, m - 1, d)
}

// Internal: the first day of date's month, a new Date.
export function startOfMonth(date) {
  return new Date(date.getFullYear(), date.getMonth(), 1)
}

// Internal: the first day of the month n months from date's (so no Jan 31 + 1 overflow into March).
export function addMonths(date, n) {
  return new Date(date.getFullYear(), date.getMonth() + n, 1)
}

// Internal: the last day of date's month, a new Date.
export function endOfMonth(date) {
  return new Date(date.getFullYear(), date.getMonth() + 1, 0)
}

// Internal: the day the week of date starts on, with weeks starting on startDay (0 Sunday to 6).
export function startOfWeek(date, startDay = 0) {
  const offset = (date.getDay() - startDay + 7) % 7

  return new Date(date.getFullYear(), date.getMonth(), date.getDate() - offset)
}

// Internal: a "YYYY-MM-DD" n days after iso (before, when negative). iso must be a valid date.
export function addDays(iso, n) {
  const date = parseIsoDate(iso)
  date.setDate(date.getDate() + n)

  return formatIsoDate(date)
}

// Internal: whether two Dates are in the same month of the same year.
export function isSameMonth(a, b) {
  return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth()
}

// Internal: the days from isoA to isoB, both "YYYY-MM-DD"; rounded, so a DST change doesn't cost a day.
export function diffDays(isoA, isoB) {
  return Math.round((parseIsoDate(isoB) - parseIsoDate(isoA)) / 86400000)
}

// Internal: the ISO 8601 week number of a Date (weeks start on Monday; week 1 has the year's first Thursday).
export function isoWeekNumber(date) {
  const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()))
  const dayNum = d.getUTCDay() || 7
  d.setUTCDate(d.getUTCDate() + 4 - dayNum)

  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1))

  return Math.ceil(((d - yearStart) / 86400000 + 1) / 7)
}

// Where the browser has no week data (Firefox has no weekInfo): the regions CLDR starts on Sunday or Saturday, the
// languages TALLKit::localeFirstDayOfWeek() starts on Sunday, else Monday.
const SUNDAY_REGIONS = new Set(
  'AG AS BD BR BS BT BW BZ CA CN CO DM DO ET GT GU HK HN ID IL IN JM JP KE KH KR LA MH MM MO MT MX MZ NI NP PA PE PH PK PR PT PY SA SG SV TH TT TW UM US VE VI WS YE ZA ZW'.split(
    ' '
  )
)
const SATURDAY_REGIONS = new Set('AE AF BH DJ DZ EG IQ IR JO KW LY OM QA SD SY'.split(' '))
const SUNDAY_LANGUAGES = new Set(['he', 'ja', 'ko', 'lo', 'ml', 'or', 'th'])

// The first day of the week of a locale, 0 (Sunday) to 6, as TALLKit::localeFirstDayOfWeek(); the page's locale when
// none is given.
export function localeFirstDayOfWeek(locale = null) {
  let intlLocale

  try {
    intlLocale = new Intl.Locale(resolveLocale(locale))
    const info = intlLocale.weekInfo ?? intlLocale.getWeekInfo?.()

    if (info?.firstDay) {
      return info.firstDay % 7
    }
  } catch {
    return 1
  }

  if (SATURDAY_REGIONS.has(intlLocale.region)) return 6

  return SUNDAY_REGIONS.has(intlLocale.region) || SUNDAY_LANGUAGES.has(intlLocale.language) ? 0 : 1
}

const EDITABLE_DATE = {
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  calendar: 'gregory',
  numberingSystem: 'latn'
}

function localeDateOrder(locale) {
  try {
    const parts = new Intl.DateTimeFormat(locale, EDITABLE_DATE).formatToParts(new Date(2000, 0, 2))

    const order = parts.filter((part) => ['day', 'month', 'year'].includes(part.type)).map((part) => part.type)

    if (order.length === 3) return order
  } catch {}

  return ['month', 'day', 'year']
}

// Internal: a "YYYY-MM-DD" as a locale writes it with 2-digit day and month, for a date typed in a field; '' when
// it can't be read.
export function formatTypedDate(iso, locale) {
  const date = parseIsoDate(iso)
  if (!date) return ''

  return new Intl.DateTimeFormat(locale, EDITABLE_DATE).format(date)
}

// Internal: the "YYYY-MM-DD" of a date typed in the locale's order (any separators), or year first when it starts
// with four digits; a 2-digit year below 70 is 20xx. null when it is not a real day.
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

// Internal: the minutes since midnight of an "HH:MM".
export function timeToMinutes(hhmm) {
  const [h, m] = hhmm.split(':').map(Number)

  return h * 60 + m
}

// Internal: the "HH:MM" (24h) of a typed time: 9:30, 9:30pm, 9h30, 930, 9pm, or the time of an ISO date-time (moved
// to the app's timezone when it has an offset). null when it is not a valid time.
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
