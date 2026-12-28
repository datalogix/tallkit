import { afterEach, describe, expect, it, vi } from 'vitest'
import { csrfHeaders, fetchWithRetry } from '../../../resources/js/utils/fetch'

describe('fetchWithRetry', () => {
  afterEach(() => {
    vi.useRealTimers()
    vi.unstubAllGlobals()
  })

  it('retries a network failure of the given fetch', async () => {
    const fetch = vi.fn().mockRejectedValueOnce(new TypeError('Failed to fetch')).mockResolvedValueOnce('ok')
    vi.stubGlobal('fetch', fetch)

    await expect(fetchWithRetry((request) => request('/zipcode'), { delay: 0 })).resolves.toBe('ok')
    expect(fetch).toHaveBeenCalledTimes(2)
  })

  it('retries a timeout and gives up after the retries', async () => {
    const timeout = Object.assign(new Error('Timeout'), { name: 'TimeoutError' })
    const fn = vi.fn().mockRejectedValue(timeout)

    await expect(fetchWithRetry(fn, { retries: 2, delay: 0 })).rejects.toBe(timeout)
    expect(fn).toHaveBeenCalledTimes(3)
  })

  it('does not retry a TypeError thrown by the callback', async () => {
    const fn = vi.fn(() => {
      throw new TypeError('undefined is not a function')
    })

    await expect(fetchWithRetry(fn, { delay: 0 })).rejects.toThrow('undefined is not a function')
    expect(fn).toHaveBeenCalledTimes(1)
  })

  it('does not retry an answer from the server', async () => {
    const fn = vi.fn().mockRejectedValue(new Error('HTTP 500'))

    await expect(fetchWithRetry(fn, { delay: 0 })).rejects.toThrow('HTTP 500')
    expect(fn).toHaveBeenCalledTimes(1)
  })

  it('stops waiting when the signal aborts', async () => {
    vi.useFakeTimers()
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    const controller = new AbortController()
    const fn = vi.fn((request) => request('/zipcode'))
    const result = fetchWithRetry(fn, { delay: 1000, signal: controller.signal })
    const assertion = expect(result).rejects.toHaveProperty('name', 'AbortError')

    await vi.advanceTimersByTimeAsync(0)
    controller.abort()
    await assertion

    expect(vi.getTimerCount()).toBe(0)
    expect(fn).toHaveBeenCalledTimes(1)
  })
})

function stubPage({ cookie = '', meta = null } = {}) {
  vi.stubGlobal('window', { location: { href: 'https://app.test/posts', origin: 'https://app.test' } })
  vi.stubGlobal('document', {
    cookie,
    querySelector: (selector) => (selector === 'meta[name="csrf-token"]' && meta ? { content: meta } : null)
  })
}

describe('csrfHeaders', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('sends the XSRF cookie to the same origin', () => {
    stubPage({ cookie: 'theme=dark; XSRF-TOKEN=abc%3D', meta: 'meta-token' })

    expect(csrfHeaders('/upload')).toEqual({ 'X-XSRF-TOKEN': 'abc=' })
    expect(csrfHeaders('https://app.test/upload')).toEqual({ 'X-XSRF-TOKEN': 'abc=' })
  })

  it('falls back to the csrf-token meta tag', () => {
    stubPage({ meta: 'meta-token' })

    expect(csrfHeaders('/upload')).toEqual({ 'X-CSRF-TOKEN': 'meta-token' })
  })

  it('sends nothing without a token', () => {
    stubPage()

    expect(csrfHeaders('/upload')).toEqual({})
  })

  it('sends nothing to another origin', () => {
    stubPage({ cookie: 'XSRF-TOKEN=abc', meta: 'meta-token' })

    expect(csrfHeaders('https://cdn.example.com/upload')).toEqual({})
    expect(csrfHeaders('//cdn.example.com/upload')).toEqual({})
  })
})
