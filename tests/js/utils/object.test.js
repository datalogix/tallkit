import { describe, expect, it } from 'vitest'
import { isPlainObject, mergeOptions } from '../../../resources/js/utils/object'

describe('mergeOptions', () => {
  it('merges nested plain objects', () => {
    expect(mergeOptions({ plugins: { a: 1 }, scales: { x: 1 } }, { plugins: { b: 2 } })).toEqual({
      plugins: { a: 1, b: 2 },
      scales: { x: 1 }
    })
  })

  it('replaces arrays and scalars', () => {
    expect(mergeOptions({ list: [1, 2], size: 1 }, { list: [3], size: 2 })).toEqual({ list: [3], size: 2 })
  })

  it('keeps the base when there is nothing to merge', () => {
    const base = { a: 1 }

    expect(mergeOptions(base, undefined)).toBe(base)
  })

  it('does not change the base object', () => {
    const base = { nested: { a: 1 } }

    mergeOptions(base, { nested: { b: 2 } })

    expect(base).toEqual({ nested: { a: 1 } })
  })
})

describe('isPlainObject', () => {
  it('accepts object literals only', () => {
    expect(isPlainObject({})).toBe(true)
    expect(isPlainObject(Object.create(null))).toBe(true)
    expect(isPlainObject([])).toBe(false)
    expect(isPlainObject(null)).toBe(false)
    expect(isPlainObject(new Date())).toBe(false)
  })
})
