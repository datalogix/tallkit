// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createCache } from '../../../resources/js/utils/cache'

beforeEach(() => vi.useFakeTimers())

afterEach(() => {
  vi.useRealTimers()
  localStorage.clear()
  sessionStorage.clear()
})

describe('createCache', () => {
  it('builds the storage key from the cache name', () => {
    expect(createCache('icons').getStorageKey('home')).toBe('tallkit.cache.icons.home')
  })

  it('returns stored values until they expire', () => {
    const cache = createCache('icons', { ttl: 1000 })

    cache.set('home', '<svg/>')
    expect(cache.get('home')).toBe('<svg/>')
    expect(JSON.parse(localStorage.getItem('tallkit.cache.icons.home')).data).toBe('<svg/>')

    vi.advanceTimersByTime(1001)

    expect(cache.get('home')).toBeNull()
    expect(localStorage.getItem('tallkit.cache.icons.home')).toBeNull()
  })

  it('reads what another page stored', () => {
    createCache('icons').set('home', 'a')

    expect(createCache('icons').get('home')).toBe('a')
    expect(createCache('icons').get('missing')).toBeNull()
  })

  it('keeps values in memory only without persist', () => {
    const cache = createCache('icons', { persist: false, ttl: 1000 })

    cache.set('home', 'a')

    expect(cache.get('home')).toBe('a')
    expect(localStorage.length).toBe(0)

    vi.advanceTimersByTime(1001)
    expect(cache.get('home')).toBeNull()
  })

  it('uses session storage when asked', () => {
    createCache('icons', { storage: 'session' }).set('home', 'a')

    expect(sessionStorage.getItem('tallkit.cache.icons.home')).not.toBeNull()
    expect(localStorage.length).toBe(0)
  })

  it('drops entries that are not cache entries', () => {
    localStorage.setItem('tallkit.cache.icons.home', '"raw"')

    expect(createCache('icons').get('home')).toBeNull()
    expect(localStorage.getItem('tallkit.cache.icons.home')).toBeNull()
  })

  it('prunes its own expired entries on write', () => {
    const cache = createCache('icons', { ttl: 1000 })

    cache.set('old', 'a')
    localStorage.setItem('tallkit.cache.other.old', JSON.stringify({ data: 'b', exp: 0 }))
    vi.advanceTimersByTime(1001)
    cache.set('new', 'c')

    expect(localStorage.getItem('tallkit.cache.icons.old')).toBeNull()
    expect(localStorage.getItem('tallkit.cache.icons.new')).not.toBeNull()
    expect(localStorage.getItem('tallkit.cache.other.old')).not.toBeNull()
  })

  it('prunes nothing without persist', () => {
    localStorage.setItem('tallkit.cache.icons.old', JSON.stringify({ data: 'a', exp: 0 }))

    createCache('icons', { persist: false }).prune()

    expect(localStorage.getItem('tallkit.cache.icons.old')).not.toBeNull()
  })
})
