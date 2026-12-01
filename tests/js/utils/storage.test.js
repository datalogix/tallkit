// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { browserStorage, getStoredPart, removeStoredPart, setStoredPart } from '../../../resources/js/utils/storage'

afterEach(() => {
  vi.restoreAllMocks()
  localStorage.clear()
  sessionStorage.clear()
})

describe('browserStorage', () => {
  it('reads and writes text', () => {
    const store = browserStorage()

    expect(store.setText('a', 12)).toBe(true)
    expect(localStorage.getItem('a')).toBe('12')
    expect(store.getText('a')).toBe('12')
    expect(store.getText('missing', 'x')).toBe('x')
  })

  it('reads and writes JSON and falls back on invalid JSON', () => {
    const store = browserStorage()

    store.set('a', { b: [1, 2] })
    expect(store.get('a')).toEqual({ b: [1, 2] })

    localStorage.setItem('broken', '{')
    expect(store.get('broken', 'fallback')).toBe('fallback')
    expect(store.get('missing', 'fallback')).toBe('fallback')
  })

  it('removes keys', () => {
    const store = browserStorage()

    store.set('a', 1)
    store.remove('a')

    expect(store.get('a')).toBeNull()
  })

  it('uses session storage when asked', () => {
    browserStorage('session').set('a', 1)

    expect(sessionStorage.getItem('a')).toBe('1')
    expect(localStorage.getItem('a')).toBeNull()
  })

  it('does nothing without a key or with an unknown storage', () => {
    const unknown = browserStorage('cookie')

    expect(unknown.setText('a', 1)).toBe(false)
    expect(unknown.getText('a', 'x')).toBe('x')
    expect(unknown.keys()).toEqual([])
    expect(() => unknown.remove('a')).not.toThrow()

    expect(browserStorage().setText('', 1)).toBe(false)
    expect(browserStorage().getText(null, 'x')).toBe('x')
  })

  it('returns fallbacks when the storage throws', () => {
    const store = browserStorage()
    const fail = () => {
      throw new Error('denied')
    }

    vi.spyOn(window, 'localStorage', 'get').mockReturnValue({
      length: 1,
      getItem: fail,
      setItem: fail,
      removeItem: fail,
      key: fail
    })

    expect(store.set('a', 1)).toBe(false)
    expect(store.getText('a', 'x')).toBe('x')
    expect(() => store.remove('a')).not.toThrow()
    expect(store.keys()).toEqual([])
  })

  it('returns fallbacks when the storage cannot be reached', () => {
    vi.spyOn(window, 'localStorage', 'get').mockImplementation(() => {
      throw new Error('blocked')
    })

    expect(browserStorage().get('a', 'x')).toBe('x')
  })

  it('does not store values JSON cannot serialize', () => {
    const circular = {}
    circular.self = circular

    expect(browserStorage().set('a', circular)).toBe(false)
  })

  it('lists keys by prefix', () => {
    const store = browserStorage()

    store.set('tallkit.a', 1)
    store.set('tallkit.b', 2)
    store.set('other', 3)

    expect(store.keys('tallkit.').sort()).toEqual(['tallkit.a', 'tallkit.b'])
    expect(store.keys()).toHaveLength(3)
  })
})

describe('stored parts', () => {
  it('reads, writes and removes one part of an object', () => {
    setStoredPart('prefs', 'theme', 'dark')
    setStoredPart('prefs', 'size', 'lg')

    expect(getStoredPart('prefs', 'theme')).toBe('dark')
    expect(getStoredPart('prefs', 'missing', 'x')).toBe('x')

    removeStoredPart('prefs', 'theme')
    expect(JSON.parse(localStorage.getItem('prefs'))).toEqual({ size: 'lg' })
  })

  it('removes the key with its last part', () => {
    setStoredPart('prefs', 'theme', 'dark')
    removeStoredPart('prefs', 'theme')

    expect(localStorage.getItem('prefs')).toBeNull()
  })

  it('replaces a value that is not an object', () => {
    localStorage.setItem('prefs', '[1]')

    expect(getStoredPart('prefs', '0', 'x')).toBe('x')
    removeStoredPart('prefs', '0')
    expect(localStorage.getItem('prefs')).toBe('[1]')

    setStoredPart('prefs', 'theme', 'dark')
    expect(JSON.parse(localStorage.getItem('prefs'))).toEqual({ theme: 'dark' })
  })
})
