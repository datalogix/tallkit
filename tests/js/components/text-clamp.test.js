// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { textClamp } from '../../../resources/js/components/text-clamp'
import { html, mount } from '../alpine'

let resized = null
let mutated = null

beforeEach(() => {
  window.ResizeObserver = vi.fn(function (callback) {
    resized = callback
    this.observe = vi.fn()
    this.disconnect = vi.fn()
  })
  window.MutationObserver = vi.fn(function (callback) {
    mutated = callback
    this.observe = vi.fn()
    this.disconnect = vi.fn()
  })
})

afterEach(() => {
  delete window.ResizeObserver
  delete window.MutationObserver
})

function setup(scrollHeight, clientHeight) {
  const root = html('<div><p>Text</p></div>')
  const text = root.querySelector('p')
  const size = { scrollHeight, clientHeight }

  Object.defineProperty(text, 'scrollHeight', { get: () => size.scrollHeight })
  Object.defineProperty(text, 'clientHeight', { get: () => size.clientHeight })

  const data = textClamp()
  data.$refs = { text }
  mount(data, root)
  resized()

  return { data, size, text }
}

describe('textClamp', () => {
  it('reads no layout in init, only when the observer first reports', () => {
    const root = html('<div><p>Text</p></div>')
    const text = root.querySelector('p')
    const scrollHeight = vi.fn(() => 160)

    Object.defineProperty(text, 'scrollHeight', { get: scrollHeight })
    Object.defineProperty(text, 'clientHeight', { get: () => 100 })

    const data = textClamp()
    data.$refs = { text }
    mount(data, root)

    expect(scrollHeight).not.toHaveBeenCalled()
    expect(data.long).toBe(false)

    resized()
    expect(data.long).toBe(true)
  })

  it('measures again once the web fonts load', async () => {
    let loaded
    Object.defineProperty(document, 'fonts', {
      configurable: true,
      value: { ready: new Promise((resolve) => (loaded = resolve)) }
    })

    const { data, size } = setup(100, 100)
    expect(data.long).toBe(false)

    size.scrollHeight = 160
    loaded()
    await document.fonts.ready
    expect(data.long).toBe(true)

    delete document.fonts
  })

  it('opens when the focus goes into the hidden lines', () => {
    const { data, size } = setup(160, 100)

    data.expand()
    expect(data.expanded).toBe(true)
    expect(data.long).toBe(true)

    size.clientHeight = 160
    data.expand()
    expect(data.expanded).toBe(true)
  })

  it('measures nothing once the text left the page', () => {
    const { data, size, text } = setup(100, 100)

    text.remove()
    size.scrollHeight = 160
    resized()
    expect(data.long).toBe(false)
  })

  it('shows the button only when the lines cut the text', () => {
    expect(setup(100, 100).data.long).toBe(false)
    expect(setup(101, 100).data.long).toBe(false)
    expect(setup(160, 100).data.long).toBe(true)
  })

  it('keeps the button while open, to close it again', () => {
    const { data, size } = setup(160, 100)

    data.toggle()
    size.clientHeight = 160
    resized()
    expect(data.expanded).toBe(true)
    expect(data.long).toBe(true)

    data.toggle()
    size.clientHeight = 100
    resized()
    expect(data.expanded).toBe(false)
    expect(data.long).toBe(true)
  })

  it('measures again when the width or the text changes', () => {
    const { data, size } = setup(160, 100)

    size.scrollHeight = 100
    resized()
    expect(data.long).toBe(false)

    size.scrollHeight = 300
    mutated()
    expect(data.long).toBe(true)
  })

  it('stops observing when destroyed', () => {
    const { data } = setup(160, 100)

    data.destroy()
    expect(data._resize.disconnect).toHaveBeenCalled()
    expect(data._mutation.disconnect).toHaveBeenCalled()
  })
})
