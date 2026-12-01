import { describe, expect, it } from 'vitest'
import { formatColor, normalizeColor, parseColor } from '../../../resources/js/utils/color'

describe('parseColor', () => {
  it('parses hex, rgb and hsl', () => {
    expect(parseColor('#ff0000')).toEqual({ r: 255, g: 0, b: 0, a: 1 })
    expect(parseColor('rgb(0, 128, 255)')).toEqual({ r: 0, g: 128, b: 255, a: 1 })
    expect(parseColor('hsl(120, 100%, 50%)')).toMatchObject({ r: 0, g: 255, b: 0 })
  })

  it('reads alpha from hex and clamps rgb values', () => {
    expect(parseColor('#f008').a).toBeCloseTo(0.533, 3)
    expect(parseColor('#FF000080').a).toBeCloseTo(0.502, 3)
    expect(parseColor('rgba(300, 0, 0, 50%)')).toEqual({ r: 255, g: 0, b: 0, a: 0.5 })
    expect(parseColor('rgba(0,0,0,2)').a).toBe(1)
  })

  it('returns null for values it cannot read', () => {
    expect(parseColor('')).toBeNull()
    expect(parseColor(42)).toBeNull()
    expect(parseColor('var(--color)')).toBeNull()
  })
})

describe('formatColor', () => {
  it('formats in every supported format', () => {
    const red = { r: 255, g: 0, b: 0, a: 0.5 }

    expect(formatColor(red)).toBe('#ff0000')
    expect(formatColor(red, 'hexa')).toBe('#ff000080')
    expect(formatColor(red, 'rgba')).toBe('rgba(255, 0, 0, 0.5)')
    expect(formatColor(red, 'hsl')).toBe('hsl(0, 100%, 50%)')
  })
})

describe('normalizeColor', () => {
  it('keeps the numbers of an hsl value', () => {
    expect(normalizeColor('hsl(1, 15%, 50%)', 'hsl')).toBe('hsl(1, 15%, 50%)')
  })

  it('wraps the hue, clamps the percentages and drops or keeps the alpha', () => {
    expect(normalizeColor('hsla(400, 150%, 50%, 0.5)', 'hsla')).toBe('hsla(40, 100%, 50%, 0.5)')
    expect(normalizeColor('hsla(10, 20%, 30%, 0.5)', 'hsl')).toBe('hsl(10, 20%, 30%)')
    expect(normalizeColor('#f008', 'hexa')).toBe('#ff000088')
  })

  it('converts between formats and rejects invalid input', () => {
    expect(normalizeColor('rgb(255, 0, 0)')).toBe('#ff0000')
    expect(normalizeColor('nope')).toBeNull()
  })
})
