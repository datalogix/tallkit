// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import { currencyFormat, formatMoney, moneyFormat } from '../../../resources/js/utils/money'

describe('moneyFormat decimal', () => {
  const brl = moneyFormat({ delimiter: ',', thousands: '.', precision: 2 })

  it('reads the typed text as a decimal amount', () => {
    expect(brl.toValue('1.234,56')).toBe('1234.56')
    expect(brl.toValue('-0,5')).toBe('-0.5')
    expect(brl.toValue('12,')).toBe('12')
    expect(brl.toValue('12,345')).toBe('12.34')
    expect(brl.toValue('')).toBeNull()
  })

  it('displays an amount with the separators and rounds past the precision', () => {
    expect(brl.fromValue(1234.5)).toBe('1.234,50')
    expect(brl.fromValue('-1234567')).toBe('-1.234.567,00')
    expect(brl.fromValue('0.005')).toBe('0,01')
    expect(brl.fromValue('-0.001')).toBe('0,00')
    expect(brl.fromValue(null)).toBe('')
  })

  it('handles currencies without decimals', () => {
    const jpy = moneyFormat({ delimiter: '.', thousands: ',', precision: 0 })

    expect(jpy.toValue('1,234')).toBe('1234')
    expect(jpy.fromValue(1234)).toBe('1,234')
  })
})

describe('moneyFormat cents', () => {
  const usd = moneyFormat({ delimiter: '.', thousands: ',', precision: 2, as: 'cents' })

  it('sends integer cents', () => {
    expect(usd.toValue('1,234.56')).toBe(123456)
    expect(usd.toValue('-0.5')).toBe(-50)
    expect(usd.toValue('99999999999999999.99')).toBe('9999999999999999999')
  })

  it('displays cents as an amount', () => {
    expect(usd.fromValue(123456)).toBe('1,234.56')
    expect(usd.fromValue('-5')).toBe('-0.05')
    expect(usd.fromValue('')).toBe('')
  })
})

describe('formatMoney', () => {
  const nbsp = '\u00a0'

  it('writes an amount in the currency of the page language, as TALLKit::formatMoney() does', () => {
    document.documentElement.lang = 'pt-BR'

    expect(currencyFormat()).toEqual({
      code: 'BRL',
      symbol: 'R$',
      delimiter: ',',
      thousands: '.',
      position: 'prepend',
      placeholder: '0,00',
      precision: 2
    })
    expect(formatMoney(1234.56)).toBe(`R$${nbsp}1.234,56`)
    expect(formatMoney(123456, { cents: true })).toBe(`R$${nbsp}1.234,56`)
    expect(formatMoney('1234.555')).toBe(`R$${nbsp}1.234,56`)
    expect(formatMoney(-10)).toBe(`-R$${nbsp}10,00`)
    expect(formatMoney(-0.004)).toBe(`R$${nbsp}0,00`)
    expect(formatMoney(1234.5, { currency: 'usd' })).toBe(`$${nbsp}1,234.50`)
    expect(formatMoney(1234.5, { currency: 'JPY' })).toBe(`¥${nbsp}1,235`)
    expect(formatMoney(1234, { currency: 'JPY', cents: true })).toBe(`¥${nbsp}1,234`)
    expect(formatMoney(1234.5, { currency: 'chf' })).toBe(`CHF${nbsp}1.234,50`)
    expect(formatMoney(null)).toBe('')
    expect(formatMoney('abc')).toBe('')
  })

  it('takes the default currency from the language when the locale has none of its own', () => {
    document.documentElement.lang = 'en-AU'
    expect(currencyFormat().code).toBe('USD')

    document.documentElement.lang = 'de'
    expect(currencyFormat().code).toBe('EUR')
    expect(currencyFormat('CHF')).toBeNull()
  })
})

describe('formatMoney input', () => {
  const nbsp = '\u00a0'

  it('takes the currency as the second argument', () => {
    document.documentElement.lang = 'pt-BR'

    expect(formatMoney(1234.5, 'USD')).toBe(`$${nbsp}1,234.50`)
    expect(formatMoney(1234.5, 'usd')).toBe(`$${nbsp}1,234.50`)
    expect(formatMoney(1234.5, null)).toBe(`R$${nbsp}1.234,50`)
  })

  it('takes the numbers TALLKit::formatMoney() takes, and is empty for the others', () => {
    document.documentElement.lang = 'pt-BR'

    expect(formatMoney('1e3')).toBe(`R$${nbsp}1.000,00`)
    expect(formatMoney('+5')).toBe(`R$${nbsp}5,00`)
    expect(formatMoney(' .5 ')).toBe(`R$${nbsp}0,50`)
    expect(formatMoney(1e21)).toBe(`R$${nbsp}1.000.000.000.000.000.000.000,00`)
    expect(formatMoney('1e3', { cents: true })).toBe(`R$${nbsp}10,00`)
    expect(formatMoney(12n)).toBe(`R$${nbsp}12,00`)
    expect(formatMoney(true)).toBe('')
    expect(formatMoney(Infinity)).toBe('')
    expect(formatMoney('1e400')).toBe('')
    expect(formatMoney('0x10')).toBe('')
    expect(formatMoney('.')).toBe('')
  })

  it('writes a currency outside the table with the separators of the locale, made once per locale', () => {
    const spy = vi.spyOn(Intl, 'NumberFormat')

    document.documentElement.lang = 'en-US'
    expect(formatMoney(1234.5, 'CHF')).toBe(`CHF${nbsp}1,234.50`)
    expect(formatMoney(10, 'CHF')).toBe(`CHF${nbsp}10.00`)
    document.documentElement.lang = 'de-DE'
    expect(formatMoney(1234.5, 'CHF')).toBe(`CHF${nbsp}1.234,50`)
    expect(spy).toHaveBeenCalledTimes(2)

    spy.mockRestore()
  })
})
