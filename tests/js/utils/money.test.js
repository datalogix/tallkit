import { describe, expect, it } from 'vitest'
import { moneyFormat } from '../../../resources/js/utils/money'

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
