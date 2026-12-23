// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { afterTransition } from '../../../resources/js/utils/animation'

describe('afterTransition', () => {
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
})
