// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { timeRelative } from '../../../resources/js/components/time-relative'
import { timeElapsed } from '../../../resources/js/components/time-elapsed'
import { html, mount } from '../alpine'

beforeEach(() => {
  vi.useFakeTimers()
  document.documentElement.lang = 'en'
})
afterEach(() => vi.useRealTimers())

function setup(seconds, text) {
  const el = html(`<time datetime="2026-01-01T10:00:00+00:00" data-tallkit-time-relative="${seconds}">${text}</time>`)

  return { el, data: mount(timeRelative(), el) }
}

describe('timeRelative', () => {
  it('keeps the server text until the unit moves, then writes it in the page locale', () => {
    const { el, data } = setup(298, '4 minutes ago (server)')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('4 minutes ago (server)')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('5 minutes ago')
    expect(el.getAttribute('datetime')).toBe('2026-01-01T10:00:00+00:00')

    data.destroy()
    vi.advanceTimersByTime(60000)
    expect(el.textContent).toBe('5 minutes ago')
  })

  it('counts down to a future moment, then past it', () => {
    const { el, data } = setup(-2, 'in 2 seconds')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('in 1 second')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('now')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('1 second ago')

    data.destroy()
  })

  it('follows the locale of the script tag', () => {
    document.documentElement.lang = 'pt-BR'

    const { el, data } = setup(3599, 'há 59 minutos')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('há 1 hora')

    data.destroy()
  })

  it('takes the text of a Livewire update and counts again from its seconds', () => {
    const { el, data } = setup(50, '50 seconds ago')

    vi.advanceTimersByTime(20000)
    expect(el.textContent).toBe('1 minute ago')

    el.setAttribute('data-tallkit-time-relative', '5')
    el.textContent = '5 seconds ago'
    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('5 seconds ago')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('6 seconds ago')

    data.destroy()
  })

  it('shares one interval with every live time and timer', () => {
    const setInterval = vi.spyOn(globalThis, 'setInterval')
    const clearInterval = vi.spyOn(globalThis, 'clearInterval')

    const first = setup(10, 'a')
    const second = setup(20, 'b')
    const timer = mount(timeElapsed(), html('<time datetime="x" data-tallkit-time-elapsed="1"></time>'))

    expect(setInterval).toHaveBeenCalledTimes(1)

    first.data.destroy()
    second.data.destroy()
    expect(clearInterval).not.toHaveBeenCalled()

    timer.destroy()
    expect(clearInterval).toHaveBeenCalledTimes(1)
  })
})
