// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { timeElapsed } from '../../../resources/js/components/time-elapsed'
import { html, mount } from '../alpine'

beforeEach(() => vi.useFakeTimers())
afterEach(() => vi.useRealTimers())

function setup(seconds, rendered = '1000') {
  const el = html(`<time data-tallkit-time-elapsed="${seconds}" data-tallkit-time-rendered="${rendered}"></time>`)

  return { el, data: mount(timeElapsed(), el) }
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

  it('starts over when an update renders it again', () => {
    const { el, data } = setup(100)

    vi.advanceTimersByTime(3000)
    el.setAttribute('data-tallkit-time-elapsed', '0')
    el.setAttribute('data-tallkit-time-rendered', '2000')
    vi.advanceTimersByTime(1000)

    expect(el.textContent).toBe('00:00:00')

    vi.advanceTimersByTime(1000)
    expect(el.textContent).toBe('00:00:01')

    data.destroy()
  })

  it('stops when an update renders the still time', () => {
    const { el } = setup(10)

    el.removeAttribute('data-tallkit-time-rendered')
    el.textContent = '00:00:30'
    vi.advanceTimersByTime(3000)

    expect(el.textContent).toBe('00:00:30')
  })
})
