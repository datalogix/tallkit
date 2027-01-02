// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import {
  dataKey,
  dataSelector,
  eventName,
  elementId,
  randomId,
  globalKey,
  idPart,
  queryAllData,
  queryData,
  shortHash,
  storageKey
} from '../../../resources/js/utils/naming'
import fixture from '../../fixtures/naming.json'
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

  it('generates ids from the given parts', () => {
    expect(elementId('field', 'name', 'error')).toBe('tallkit-field-name-error')
    expect(elementId('field', 0)).toBe('tallkit-field-0')
    expect(elementId('field', 'user.email')).toBe('tallkit-field-user-email')
    expect(elementId('field', 'items[0]')).toBe('tallkit-field-items-0')
    expect(randomId('field', '')).toMatch(/^tallkit-field-[a-z0-9]{8}$/)
    expect(randomId('field')).toMatch(/^tallkit-field-[a-z0-9]{8}$/)
    expect(randomId('field', 'trigger')).toMatch(/^tallkit-field-[a-z0-9]{8}-trigger$/)
  })

  it('adds a short hash to a name that is not already a slug', () => {
    expect(elementId('field', 'User Name')).toBe(`tallkit-field-user-name-${shortHash('User Name')}`)
    expect(idPart('a.b')).not.toBe(idPart('ab'))
    expect(idPart('Ab')).not.toBe(idPart('ab'))
    expect(idPart('  Ação Rápida! 2 ')).toBe(`acao-rapida-2-${shortHash('  Ação Rápida! 2 ')}`)
    expect(idPart('!')).toBe(shortHash('!'))
    expect(idPart('')).toBe(shortHash(''))
  })

  it('matches the PHP helpers on the shared fixture', () => {
    for (const [value, expected] of fixture.shortHash) expect(shortHash(value)).toBe(expected)
    for (const [value, expected] of fixture.idPart) expect(idPart(value)).toBe(expected)
    for (const [args, expected] of fixture.elementId) expect(elementId(...args)).toBe(expected)
  })

  it('hashes text into a short stable string', () => {
    expect(shortHash('abc')).toBe(shortHash('abc'))
    expect(shortHash('abc')).not.toBe(shortHash('abd'))
    expect(shortHash('abc')).toMatch(/^[a-z0-9]{7}$/)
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
