// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { emit, listenWhileConnected, onFormReset } from '../../../resources/js/utils/event'
import { fakeAlpine, html } from '../alpine'

let alpine

beforeEach(() => {
  alpine = fakeAlpine()
})

afterEach(() => {
  vi.useRealTimers()
  delete window.Alpine
})

describe('emit', () => {
  it('dispatches a custom event that does not bubble by default', () => {
    const parent = html('<div><span></span></div>')
    const el = parent.firstElementChild
    const own = vi.fn()
    const outer = vi.fn()

    el.addEventListener('opened', own)
    parent.addEventListener('opened', outer)

    const event = emit(el, 'opened', { id: 1 })

    expect(event).toBeInstanceOf(CustomEvent)
    expect(own.mock.calls[0][0].detail).toEqual({ id: 1 })
    expect(outer).not.toHaveBeenCalled()
  })

  it('bubbles and can be cancelled when asked', () => {
    const parent = html('<div><span></span></div>')
    parent.addEventListener('close', (e) => e.preventDefault())

    const event = emit(parent.firstElementChild, 'close', {}, { bubbles: true, cancelable: true })

    expect(event.defaultPrevented).toBe(true)
  })

  it('dispatches later in a microtask', async () => {
    const el = html('<div></div>')
    const listener = vi.fn()

    el.addEventListener('ready', listener)

    expect(emit(el, 'ready', {}, { later: true })).toBeNull()
    expect(listener).not.toHaveBeenCalled()

    await Promise.resolve()
    expect(listener).toHaveBeenCalledOnce()
  })

  it('returns null without an element', () => {
    expect(emit(null, 'x')).toBeNull()
  })
})

describe('listenWhileConnected', () => {
  it('stops listening when the root is removed or on stop', () => {
    const root = html('<div></div>')
    const handler = vi.fn()

    listenWhileConnected(root, document, 'keydown', handler)
    document.dispatchEvent(new Event('keydown'))
    alpine.remove(root)
    document.dispatchEvent(new Event('keydown'))

    expect(handler).toHaveBeenCalledOnce()

    const stop = listenWhileConnected(root, document, 'keydown', handler)
    stop()
    document.dispatchEvent(new Event('keydown'))

    expect(handler).toHaveBeenCalledOnce()
  })

  it('does nothing without a target', () => {
    expect(listenWhileConnected(html('<div></div>'), null, 'x', vi.fn())).toBeTypeOf('function')
  })
})

describe('onFormReset', () => {
  it('calls back after the reset while the root is connected', () => {
    vi.useFakeTimers()

    const form = html('<form><div></div></form>')
    const root = form.firstElementChild
    const callback = vi.fn()

    onFormReset(root, form, callback)

    form.dispatchEvent(new Event('reset'))
    expect(callback).not.toHaveBeenCalled()
    vi.runAllTimers()
    expect(callback).toHaveBeenCalledOnce()

    form.dispatchEvent(new Event('reset'))
    root.remove()
    vi.runAllTimers()
    expect(callback).toHaveBeenCalledOnce()
  })
})
