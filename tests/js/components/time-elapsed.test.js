// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { timeElapsed } from '../../../resources/js/components/time-elapsed'
import { html, mount } from '../alpine'

beforeEach(() => vi.useFakeTimers())
afterEach(() => vi.useRealTimers())

function setup(seconds, value = '2026-01-01T10:00:00+00:00') {
  const el = html(`<time datetime="${value}" data-tallkit-time-elapsed="${seconds}"></time>`)

  return { el, data: mount(timeElapsed(), el) }
}

// What a Livewire update does to the element: the server's seconds and text, with the same or another start.
function rerender(el, seconds, value = el.getAttribute('datetime')) {
  el.setAttribute('datetime', value)
  el.setAttribute('data-tallkit-time-elapsed', String(seconds))
}

describe('timeElapsed', () => {
  it('counts from the seconds the server rendered, every second', () => {
    const { el, data } = setup(3599)

    expect(el.textContent).toBe('00:59:59')

    vi.advanceTimersByTime(2000)
    expect(el.textContent).toBe('01:00:01')

    data.destroy()
    vi.advanceTimersByTime(5000)
    expect(el.textContent).toBe('01:00:01')
  })

  it('keeps counting from its own start when an update renders the same value again', () => {
    const { el, data } = setup(100)

    vi.advanceTimersByTime(5000)
    // The server's seconds lag behind the browser (latency, whole seconds): they must not pull the count back.
    rerender(el, 103)
    vi.advanceTimersByTime(1000)

    expect(el.textContent).toBe('00:01:46')

    data.destroy()
  })

  it('starts over when an update changes the value', () => {
    const { el, data } = setup(100)

    vi.advanceTimersByTime(3000)
    rerender(el, 0, '2026-01-01T11:00:00+00:00')
    vi.advanceTimersByTime(1000)

    expect(el.textContent).toBe('00:00:00')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('00:00:01')

    data.destroy()
  })

  it('shows zero until a value in the future, then counts', () => {
    const { el, data } = setup(-3)

    expect(el.textContent).toBe('00:00:00')

    vi.advanceTimersByTime(2000)
    expect(el.textContent).toBe('00:00:00')

    vi.advanceTimersByTime(3000)
    expect(el.textContent).toBe('00:00:02')

    data.destroy()
  })

  it('stops when an update renders the still time', () => {
    const { el } = setup(10)

    el.removeAttribute('data-tallkit-time-elapsed')
    el.textContent = '00:00:30'
    vi.advanceTimersByTime(3000)

    expect(el.textContent).toBe('00:00:30')
  })
})
