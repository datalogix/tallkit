import { afterEach, describe, expect, it, vi } from 'vitest'
import { debounce, readingDuration, toMilliseconds } from '../../../resources/js/utils/timer'

describe('toMilliseconds', () => {
  it('reads milliseconds and seconds', () => {
    expect(toMilliseconds(200)).toBe(200)
    expect(toMilliseconds('200ms')).toBe(200)
    expect(toMilliseconds('1.5s')).toBe(1500)
    expect(toMilliseconds('1 s')).toBe(1000)
    expect(toMilliseconds('2S')).toBe(2000)
    expect(toMilliseconds('10m')).toBe(10)
  })

  it('falls back on text that is not a number and never goes below zero', () => {
    expect(toMilliseconds('soon', 300)).toBe(300)
    expect(toMilliseconds(null)).toBe(0)
    expect(toMilliseconds(-50)).toBe(0)
  })
})

describe('readingDuration', () => {
  it('keeps short and long texts between 3 and 9 seconds', () => {
    expect(readingDuration()).toBe(3000)
    expect(readingDuration('Saved', 'x'.repeat(500))).toBe(9000)
  })

  it('grows with the length of the text', () => {
    expect(readingDuration('', 'x'.repeat(30))).toBe(4300)
  })
})

describe('debounce', () => {
  afterEach(() => {
    vi.useRealTimers()
  })

  it('calls once with the last arguments after the delay', () => {
    vi.useFakeTimers()
    const callback = vi.fn()
    const debounced = debounce(callback, 100)

    debounced(1)
    vi.advanceTimersByTime(50)
    debounced(2)
    vi.advanceTimersByTime(99)
    expect(callback).not.toHaveBeenCalled()

    vi.advanceTimersByTime(1)
    expect(callback).toHaveBeenCalledOnce()
    expect(callback).toHaveBeenCalledWith(2)
  })

  it('can be cancelled', () => {
    vi.useFakeTimers()
    const callback = vi.fn()
    const debounced = debounce(callback, 100)

    debounced()
    debounced.cancel()
    vi.advanceTimersByTime(100)

    expect(callback).not.toHaveBeenCalled()
  })
})
