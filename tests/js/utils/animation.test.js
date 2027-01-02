// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { afterTransition, collapse, fadeOut, transitionDuration } from '../../../resources/js/utils/animation'

describe('transitions', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.stubGlobal('requestAnimationFrame', (callback) => setTimeout(callback, 0))
    vi.stubGlobal('cancelAnimationFrame', (id) => clearTimeout(id))
  })

  afterEach(() => {
    vi.useRealTimers()
    vi.unstubAllGlobals()
  })

  const element = (duration) => {
    const el = document.createElement('div')
    el.style.transitionDuration = duration
    document.body.append(el)

    return el
  }

  it('calls back on the next frame without a transition', () => {
    const callback = vi.fn()

    afterTransition(element('0s'), callback)
    expect(callback).not.toHaveBeenCalled()

    vi.advanceTimersByTime(1)
    expect(callback).toHaveBeenCalledOnce()
  })

  it('calls back once on its own transitionend, not a child one', () => {
    const callback = vi.fn()
    const el = element('200ms')
    const child = el.appendChild(document.createElement('span'))

    afterTransition(el, callback)
    vi.advanceTimersByTime(1)

    child.dispatchEvent(new Event('transitionend', { bubbles: true }))
    expect(callback).not.toHaveBeenCalled()

    el.dispatchEvent(new Event('transitionend'))
    vi.advanceTimersByTime(500)
    expect(callback).toHaveBeenCalledOnce()
  })

  it('calls back after the duration when no transitionend comes, unless cancelled', () => {
    const callback = vi.fn()
    const cancelled = vi.fn()

    afterTransition(element('200ms'), callback)
    afterTransition(element('200ms'), cancelled)()

    vi.advanceTimersByTime(300)
    expect(callback).toHaveBeenCalledOnce()
    expect(cancelled).not.toHaveBeenCalled()
  })

  it('reads the longest duration plus delay', () => {
    const el = element('100ms, 0.3s')
    el.style.transitionDelay = '50ms'

    expect(transitionDuration(el)).toBe(350)
  })

  it('fades out on the next frame and finishes on transitionend', () => {
    const el = element('200ms')
    const onDone = vi.fn()
    el.classList.add('opacity-100')

    fadeOut(el, { onDone })
    vi.advanceTimersByTime(1)
    expect(el.classList.contains('opacity-0')).toBe(true)
    expect(el.classList.contains('opacity-100')).toBe(false)
    expect(onDone).not.toHaveBeenCalled()

    el.dispatchEvent(new Event('transitionend'))
    vi.advanceTimersByTime(500)
    expect(onDone).toHaveBeenCalledOnce()
  })

  it('finishes a fade without transitionend after the duration and a margin, unless cancelled', () => {
    const onDone = vi.fn()
    const cancelled = vi.fn()

    fadeOut(element('200ms'), { onDone })
    fadeOut(element('200ms'), { onDone: cancelled })()

    vi.advanceTimersByTime(249)
    expect(onDone).not.toHaveBeenCalled()

    vi.advanceTimersByTime(1)
    expect(onDone).toHaveBeenCalledOnce()
    expect(cancelled).not.toHaveBeenCalled()
  })

  it('collapses at once without a transition and clears its inline styles', () => {
    const el = element('0s')
    const onDone = vi.fn()

    collapse(el, { onDone })

    expect(onDone).toHaveBeenCalledOnce()
    expect(el.getAttribute('style')).not.toMatch(/height|overflow|opacity/)
  })
})
