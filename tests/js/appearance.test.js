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
  it('keeps whether the page is dark in a field a toggle can bind to', () => {
    mockSystem(true)

    appearance.init('light')
    expect(appearance.dark).toBe(false)

    appearance.apply('system')
    expect(appearance.dark).toBe(true)

    appearance.apply('light')
    expect(appearance.dark).toBe(false)
  })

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

  it('shows a mode without storing it when persist is off', () => {
    mockSystem(false)
    appearance.init('light')

    appearance.apply('dark', { persist: false })

    expect(appearance.mode).toBe('dark')
    expect(localStorage.getItem(KEY)).toBeNull()
  })

  it('toggles between light and dark', () => {
    mockSystem(false)
    appearance.init('light')

    appearance.toggle()
    expect(appearance.isDark()).toBe(true)
    expect(localStorage.getItem(KEY)).toBe('dark')

    appearance.toggle()
    expect(appearance.isDark()).toBe(false)
    expect(localStorage.getItem(KEY)).toBe('light')
  })

  it('adds its listeners once however many times it is initialized', async () => {
    mockSystem(false)
    vi.resetModules()
    const fresh = (await import('../../resources/js/appearance')).appearance
    const add = vi.spyOn(window, 'addEventListener')
    window.tallkit = { appearance: fresh }

    fresh.init('light')
    fresh.init('light')

    expect(add.mock.calls.filter(([type]) => type === 'storage')).toHaveLength(1)
  })
})
