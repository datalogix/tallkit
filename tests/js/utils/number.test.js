import { describe, expect, it } from 'vitest'
import { clamp, toNumber } from '../../../resources/js/utils/number'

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
