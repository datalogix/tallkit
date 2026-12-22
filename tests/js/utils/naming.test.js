// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import {
  dataKey,
  dataSelector,
  eventName,
  generateId,
  globalKey,
  queryAllData,
  queryData,
  storageKey
} from '../../../resources/js/utils/naming'
import { html } from '../alpine'

describe('naming', () => {
  it('builds prefixed event names and data attributes', () => {
    expect(eventName('toast')).toBe('tallkit:toast')
    expect(dataKey('field')).toBe('data-tallkit-field')
  })

  it('builds the names of the properties kept on window', () => {
    expect(globalKey('ToastQueue')).toBe('__tallkitToastQueue')
  })

  it('builds storage keys only when every part has a value', () => {
    expect(storageKey('sidebar', 'open')).toBe('tallkit.sidebar.open')
    expect(storageKey('sidebar', '')).toBeNull()
    expect(storageKey('sidebar', null)).toBeNull()
  })

  it('generates slugged ids from the given parts', () => {
    expect(generateId('field', 'User Name', 'error')).toBe('tallkit-field-user-name-error')
    expect(generateId('field')).toMatch(/^tallkit-field-[a-z0-9]+$/)
  })

  it('builds data selectors with an escaped value', () => {
    expect(dataSelector('field')).toBe('[data-tallkit-field]')
    expect(dataSelector('field', '')).toBe('[data-tallkit-field]')
    expect(dataSelector('field', 'a"b')).toBe('[data-tallkit-field="a\\"b"]')
    expect(dataSelector('step', 'two')).toBe('[data-tallkit-step="two"]')
  })

  it('queries elements by data attribute', () => {
    const root = html('<div><i data-tallkit-step="1"></i><i data-tallkit-step="2"></i></div>')

    expect(queryData(root, 'step', 2)).toBe(root.lastElementChild)
    expect(queryData(root, 'missing')).toBeNull()
    expect(queryData(null, 'step')).toBeNull()
    expect(queryAllData(root, 'step')).toHaveLength(2)
    expect(queryAllData(null, 'step')).toEqual([])
  })
})
