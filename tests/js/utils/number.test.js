// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from 'vitest'
import { formatFileSize } from '../../../resources/js/utils/file'
import { formatMoney } from '../../../resources/js/utils/money'
import { readScriptOptions } from '../../../resources/js/utils/script-options'
import {
  clamp,
  formatElapsed,
  formatNumber,
  numberFormatter,
  numberSeparators,
  stepNumber,
  toNumber
} from '../../../resources/js/utils/number'

describe('toNumber', () => {
  it('parses numeric strings', () => {
    expect(toNumber('12.5')).toBe(12.5)
    expect(toNumber(3)).toBe(3)
  })

  it('returns the fallback for non-numeric values', () => {
    expect(toNumber('abc')).toBeNull()
    expect(toNumber('abc', 0)).toBe(0)
    expect(toNumber(Infinity, 1)).toBe(1)
  })
})

describe('clamp', () => {
  it('keeps the value between min and max', () => {
    expect(clamp(5, 0, 10)).toBe(5)
    expect(clamp(-1, 0, 10)).toBe(0)
    expect(clamp(11, 0, 10)).toBe(10)
  })
})

describe('formatElapsed', () => {
  it('formats hours, minutes and seconds as the PHP helper does', () => {
    expect(formatElapsed(-5)).toBe('00:00:00')
    expect(formatElapsed(59.9)).toBe('00:00:59')
    expect(formatElapsed(5025)).toBe('01:23:45')
    expect(formatElapsed(93601)).toBe('26:00:01')
    expect(formatElapsed('abc')).toBe('00:00:00')
  })
})

describe('number separators', () => {
  const nbsp = '\u00a0'

  const setSeparators = (decimal, thousands) => {
    const script = document.createElement('script')

    if (decimal !== null) script.setAttribute('data-tallkit-decimal-separator', decimal)
    if (thousands !== null) script.setAttribute('data-tallkit-thousands-separator', thousands)

    readScriptOptions(script)
  }

  afterEach(() => {
    readScriptOptions(null)
  })

  it('uses the locale separators without the script tag options', () => {
    document.documentElement.lang = 'en-US'

    expect(numberSeparators()).toEqual({ decimal: '.', thousands: ',' })
    expect(formatNumber(1234.5, { maximumFractionDigits: 1 })).toBe('1,234.5')
  })

  it('uses tallkit.number separators from the script tag, as TALLKit::formatNumber() does', () => {
    document.documentElement.lang = 'en-US'
    setSeparators(',', '.')

    expect(numberSeparators()).toEqual({ decimal: ',', thousands: '.' })
    expect(formatNumber(1234.5, { maximumFractionDigits: 1 })).toBe('1.234,5')
    expect(formatFileSize(1536)).toBe('1,5 KB')
    expect(formatMoney(1234.5, 'CHF')).toBe(`CHF${nbsp}1.234,50`)
    expect(formatMoney(1234.5, 'USD')).toBe(`$${nbsp}1,234.50`)
  })

  it('keeps the locale separator that is not set', () => {
    document.documentElement.lang = 'en-US'
    setSeparators(null, '')

    expect(numberSeparators()).toEqual({ decimal: '.', thousands: '' })
    expect(formatNumber(1234.5, { maximumFractionDigits: 1 })).toBe('1234.5')
  })
})

describe('numberFormatter', () => {
  it('makes one formatter per locale and options', () => {
    const formatter = numberFormatter('en-US', { maximumFractionDigits: 1 })

    expect(numberFormatter('en-US', { maximumFractionDigits: 1 })).toBe(formatter)
    expect(numberFormatter('pt-BR', { maximumFractionDigits: 1 })).not.toBe(formatter)
    expect(formatter.format(1234.56)).toBe('1,234.6')
  })
})

describe('stepNumber', () => {
  it('steps from the value by the step', () => {
    expect(stepNumber('5')).toBe(6)
    expect(stepNumber('5', { direction: -1 })).toBe(4)
    expect(stepNumber('5', { times: 10 })).toBe(15)
    expect(stepNumber('', {})).toBe(1)
    expect(stepNumber('', { direction: -1 })).toBe(-1)
  })

  it('keeps the decimals of the step without float noise', () => {
    expect(stepNumber('0.1', { step: '0.2' })).toBe(0.2)
    expect(stepNumber('0.2', { step: '0.1' })).toBe(0.3)
    expect(stepNumber('1.15', { step: '0.05', direction: -1 })).toBe(1.1)
    expect(stepNumber('1', { step: '1e-2' })).toBe(1.01)
  })

  it('snaps a value off the step to the next multiple counted from min', () => {
    expect(stepNumber('7', { step: '5' })).toBe(10)
    expect(stepNumber('7', { step: '5', direction: -1 })).toBe(5)
    expect(stepNumber('4', { step: '5', min: '2' })).toBe(7)
    expect(stepNumber('4', { step: '5', min: '2', direction: -1 })).toBe(2)
  })

  it('clamps into min and max', () => {
    expect(stepNumber('9', { max: '10', times: 10 })).toBe(10)
    expect(stepNumber('', { min: '5' })).toBe(5)
    expect(stepNumber('1', { min: '0', direction: -1, times: 10 })).toBe(0)
  })

  it('steps by one when the step is any or not a positive number', () => {
    expect(stepNumber('1.5', { step: 'any' })).toBe(2)
    expect(stepNumber('1', { step: '0' })).toBe(2)
    expect(stepNumber('1', { step: '-2', direction: -1 })).toBe(0)
  })
})
