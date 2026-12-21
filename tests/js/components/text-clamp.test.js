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

  return { data: mount(data, root), size }
}

describe('textClamp', () => {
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
