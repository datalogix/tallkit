import { afterEach, describe, expect, it, vi } from 'vitest'
import { fetchWithRetry } from '../../../resources/js/utils/fetch'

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
