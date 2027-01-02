import { afterEach, describe, expect, it, vi } from 'vitest'
import { readScriptOptions } from '../../../resources/js/utils/script-options'
import {
  addDays,
  relativeTimeParts,
  dateTimeFormatter,
  addMonths,
  diffDays,
  endOfMonth,
  formatIsoDate,
  formatTypedDate,
  isSameMonth,
  isoWeekNumber,
  localeFirstDayOfWeek,
  normalizeIsoDate,
  parseIsoDate,
  parseTypedDate,
  parseTypedTime,
  startOfMonth,
  startOfWeek,
  timeToMinutes,
  typedDatePattern
} from '../../../resources/js/utils/datetime'
import firstDays from '../../fixtures/first-day-of-week.json'

describe('normalizeIsoDate', () => {
  it('keeps the date part of valid dates', () => {
    expect(normalizeIsoDate('2026-02-28')).toBe('2026-02-28')
    expect(normalizeIsoDate('2026-02-28 10:30')).toBe('2026-02-28')
  })

  it('rejects impossible and malformed dates', () => {
    expect(normalizeIsoDate('2026-02-30')).toBeNull()
    expect(normalizeIsoDate('28/02/2026')).toBeNull()
    expect(normalizeIsoDate(null)).toBeNull()
  })

  it('accepts years before 1000', () => {
    expect(normalizeIsoDate('0999-01-02')).toBe('0999-01-02')
  })
})

describe('instants in the app timezone', () => {
  const stubTimeZone = (timezone) =>
    readScriptOptions({
      dataset: {},
      getAttribute: (name) => (name === 'data-tallkit-timezone' ? timezone : null)
    })

  afterEach(() => {
    readScriptOptions(null)
  })

  it('reads an instant in the app timezone', () => {
    stubTimeZone('America/Sao_Paulo')

    expect(normalizeIsoDate('2026-03-01T02:00:00Z')).toBe('2026-02-28')
    expect(normalizeIsoDate('2026-03-01T02:00:00.000000Z')).toBe('2026-02-28')
    expect(parseTypedTime('2026-02-28T12:00:00Z')).toBe('09:00')
    expect(parseTypedTime('2026-02-28T12:00:00+01:00')).toBe('08:00')
  })

  it('keeps the written time for a timezone the browser does not know', () => {
    stubTimeZone('Not/AZone')

    expect(normalizeIsoDate('2026-03-01T02:00:00Z')).toBe('2026-03-01')
    expect(parseTypedTime('2026-03-01T02:00:00Z')).toBe('02:00')
  })
})

describe('parseIsoDate', () => {
  it('builds a local date or null', () => {
    expect(parseIsoDate('2026-02-28')).toEqual(new Date(2026, 1, 28))
    expect(parseIsoDate('2026-02-30')).toBeNull()
  })
})

describe('months', () => {
  const date = new Date(2026, 0, 31)

  it('finds the start and end of the month', () => {
    expect(formatIsoDate(startOfMonth(date))).toBe('2026-01-01')
    expect(formatIsoDate(endOfMonth(new Date(2028, 1, 10)))).toBe('2028-02-29')
  })

  it('adds months from the first day, across years', () => {
    expect(formatIsoDate(addMonths(date, 1))).toBe('2026-02-01')
    expect(formatIsoDate(addMonths(date, -1))).toBe('2025-12-01')
  })

  it('compares months', () => {
    expect(isSameMonth(date, new Date(2026, 0, 1))).toBe(true)
    expect(isSameMonth(date, new Date(2025, 0, 31))).toBe(false)
  })
})

describe('localeFirstDayOfWeek', () => {
  it('reads the first day of the week of the locale', () => {
    expect(localeFirstDayOfWeek('en-US')).toBe(0)
    expect(localeFirstDayOfWeek('pt-BR')).toBe(0)
    expect(localeFirstDayOfWeek('en-GB')).toBe(1)
  })

  it('falls back to the page locale', () => {
    vi.stubGlobal('document', { documentElement: { lang: 'en-GB' } })

    expect(localeFirstDayOfWeek('not a locale!')).toBe(1)
    expect(localeFirstDayOfWeek()).toBe(1)

    vi.unstubAllGlobals()
  })

  it('matches the shared fixture TALLKit::localeFirstDayOfWeek() is tested with, whatever the browser week data', () => {
    for (const [locale, day] of Object.entries(firstDays)) expect(localeFirstDayOfWeek(locale), locale).toBe(day)

    const { Locale } = Intl

    vi.stubGlobal(
      'Intl',
      Object.assign(Object.create(Intl), {
        Locale: class extends Locale {
          get weekInfo() {
            return { firstDay: 3 }
          }

          getWeekInfo() {
            return { firstDay: 3 }
          }
        }
      })
    )

    for (const [locale, day] of Object.entries(firstDays)) expect(localeFirstDayOfWeek(locale), locale).toBe(day)

    vi.unstubAllGlobals()
  })
})

describe('formatTypedDate', () => {
  it('formats in the order of the locale', () => {
    expect(formatTypedDate('2026-02-28', 'pt-BR')).toBe('28/02/2026')
    expect(formatTypedDate('2026-02-28', 'en-US')).toBe('02/28/2026')
  })

  it('returns an empty text for an invalid date', () => {
    expect(formatTypedDate('2026-02-30', 'pt-BR')).toBe('')
  })
})

describe('date math', () => {
  it('adds days across months and counts the days between dates', () => {
    expect(addDays('2026-01-31', 1)).toBe('2026-02-01')
    expect(diffDays('2026-03-01', '2026-03-31')).toBe(30)
  })

  it('finds the start of the week for the given first day', () => {
    const wednesday = new Date(2026, 10, 11)

    expect(formatIsoDate(startOfWeek(wednesday))).toBe('2026-11-08')
    expect(formatIsoDate(startOfWeek(wednesday, 1))).toBe('2026-11-09')
  })

  it('computes the ISO week number', () => {
    expect(isoWeekNumber(new Date(2026, 0, 1))).toBe(1)
    expect(isoWeekNumber(new Date(2027, 0, 1))).toBe(53)
  })
})

describe('parseTypedDate', () => {
  it('reads the order of the locale', () => {
    expect(parseTypedDate('28/02/2026', 'pt-BR')).toBe('2026-02-28')
    expect(parseTypedDate('02/28/2026', 'en-US')).toBe('2026-02-28')
  })

  it('reads year-first text and two-digit years', () => {
    expect(parseTypedDate('2026-02-28', 'pt-BR')).toBe('2026-02-28')
    expect(parseTypedDate('28/02/69', 'pt-BR')).toBe('2069-02-28')
    expect(parseTypedDate('28/02/70', 'pt-BR')).toBe('1970-02-28')
  })

  it('keeps four digits for years before 1000', () => {
    expect(parseTypedDate('01/02/0999', 'en-US')).toBe('0999-01-02')
  })

  it('rejects incomplete or impossible dates', () => {
    expect(parseTypedDate('28/02', 'pt-BR')).toBeNull()
    expect(parseTypedDate('31/02/2026', 'pt-BR')).toBeNull()
  })
})

describe('parseTypedTime', () => {
  it('reads the accepted time formats', () => {
    expect(parseTypedTime('9:05')).toBe('09:05')
    expect(parseTypedTime('14h30')).toBe('14:30')
    expect(parseTypedTime('930pm')).toBe('21:30')
    expect(parseTypedTime('12 am')).toBe('00:00')
    expect(parseTypedTime('2026-02-28T08:15:00')).toBe('08:15')
  })

  it('rejects out of range times', () => {
    expect(parseTypedTime('24:00')).toBeNull()
    expect(parseTypedTime('13pm')).toBeNull()
    expect(parseTypedTime('')).toBeNull()
  })

  it('converts a time to minutes', () => {
    expect(timeToMinutes('01:30')).toBe(90)
  })
})

describe('dateTimeFormatter', () => {
  it('makes one formatter per locale and options', () => {
    const formatter = dateTimeFormatter('en-US', { month: 'long' })

    expect(dateTimeFormatter('en-US', { month: 'long' })).toBe(formatter)
    expect(dateTimeFormatter('pt-BR', { month: 'long' })).not.toBe(formatter)
    expect(formatter.format(new Date(2026, 0, 2))).toBe('January')
  })

  it('falls back to the fallback options for options the browser refuses', () => {
    const formatter = dateTimeFormatter('en-US', { dateStyle: 'huge' }, { dateStyle: 'short' })

    expect(formatter.resolvedOptions().dateStyle).toBe('short')
  })

  it('throws for refused options when the fallback is null', () => {
    expect(() => dateTimeFormatter('en-US', { timeZone: 'Nowhere/Never' }, null)).toThrow()
  })
})

describe('typedDatePattern', () => {
  it('spells the typing mask in the locale order and separators', () => {
    expect(typedDatePattern('en-US')).toBe('mm/dd/yyyy')
    expect(typedDatePattern('pt-BR', { day: 'dd', month: 'mm', year: 'aaaa' })).toBe('dd/mm/aaaa')
    expect(typedDatePattern('de-DE')).toBe('dd.mm.yyyy')
  })
})

describe('relativeTimeParts', () => {
  it('picks the largest whole unit, negative in the past', () => {
    expect(relativeTimeParts(0)).toEqual({ unit: 'second', value: 0 })
    expect(relativeTimeParts(0.6)).toEqual({ unit: 'second', value: 0 })
    expect(relativeTimeParts(59)).toEqual({ unit: 'second', value: -59 })
    expect(relativeTimeParts(60)).toEqual({ unit: 'minute', value: -1 })
    expect(relativeTimeParts(-7200)).toEqual({ unit: 'hour', value: 2 })
    expect(relativeTimeParts(86400 * 6)).toEqual({ unit: 'day', value: -6 })
    expect(relativeTimeParts(86400 * 14)).toEqual({ unit: 'week', value: -2 })
    expect(relativeTimeParts(86400 * 45)).toEqual({ unit: 'month', value: -1 })
    expect(relativeTimeParts(86400 * 800)).toEqual({ unit: 'year', value: -2 })
  })
})
