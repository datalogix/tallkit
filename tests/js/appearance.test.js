// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { appearance } from '../../resources/js/appearance'
import { storageKey } from '../../resources/js/utils'

const KEY = storageKey('appearance')

const mockSystem = (dark) =>
  vi.spyOn(window, 'matchMedia').mockReturnValue({ matches: dark, addEventListener: () => {} })

beforeEach(() => {
  window.tallkit = { appearance }
})

afterEach(() => {
  vi.restoreAllMocks()
  localStorage.clear()
  document.documentElement.classList.remove('dark')
  delete window.tallkit
})

describe('appearance', () => {
  it('opens in the initial appearance without storing it', () => {
    mockSystem(true)

    appearance.init('light')

    expect(appearance.mode).toBe('light')
    expect(appearance.isDark()).toBe(false)
    expect(localStorage.getItem(KEY)).toBeNull()
  })

  it('falls back to system for an unknown initial appearance', () => {
    mockSystem(true)

    appearance.init('sepia')

    expect(appearance.mode).toBe('system')
    expect(appearance.isDark()).toBe(true)
  })

  it.each(['system', 'light', 'dark'])('keeps a stored %s choice over the initial appearance', (mode) => {
    mockSystem(false)
    localStorage.setItem(KEY, mode)

    appearance.init(mode === 'dark' ? 'light' : 'dark')

    expect(appearance.mode).toBe(mode)
    expect(appearance.isDark()).toBe(mode === 'dark')
  })

  it('stores system as a choice', () => {
    mockSystem(false)
    appearance.init('dark')

    appearance.apply('system')

    expect(localStorage.getItem(KEY)).toBe('system')
    expect(appearance.mode).toBe('system')
    expect(appearance.isDark()).toBe(false)
  })

  it('ignores an unknown mode', () => {
    mockSystem(false)
    appearance.init('light')

    appearance.apply('sepia')

    expect(appearance.mode).toBe('light')
    expect(localStorage.getItem(KEY)).toBeNull()
  })

  it('follows a choice made in another tab, and the initial appearance when it is cleared', () => {
    mockSystem(false)
    appearance.init('dark')

    window.dispatchEvent(new StorageEvent('storage', { key: KEY, newValue: 'system' }))
    expect(appearance.mode).toBe('system')
    expect(appearance.isDark()).toBe(false)

    window.dispatchEvent(new StorageEvent('storage', { key: KEY, newValue: null }))
    expect(appearance.mode).toBe('dark')
    expect(appearance.isDark()).toBe(true)
  })
})
