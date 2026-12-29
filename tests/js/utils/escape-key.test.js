// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { isEscapeHandled, pushEscapeLayer, removeEscapeLayer } from '../../../resources/js/utils/escape-key'

const press = () => {
  const event = new KeyboardEvent('keydown', { key: 'Escape', bubbles: true })
  document.body.dispatchEvent(event)
  return event
}

describe('isEscapeHandled', () => {
  let layer

  afterEach(() => removeEscapeLayer(layer))

  it('marks an Escape a layer closed', () => {
    document.body.innerHTML = '<div id="box"><button id="b"></button></div>'
    layer = { close: () => {}, popoverElement: null, ariaTrigger: document.getElementById('b') }
    pushEscapeLayer(layer)

    const event = press()

    expect(isEscapeHandled(event)).toBe(true)
    expect(isEscapeHandled(event, document.getElementById('box'))).toBe(true)
  })

  it('lets a container take an Escape a transient layer inside it closed', () => {
    document.body.innerHTML = '<div id="box"><button id="b"></button></div><div id="other"></div>'
    layer = {
      close: () => (layer.ariaTrigger = null),
      popoverElement: null,
      ariaTrigger: document.getElementById('b'),
      transient: true
    }
    pushEscapeLayer(layer)

    const event = press()

    expect(isEscapeHandled(event)).toBe(true)
    expect(isEscapeHandled(event, document.getElementById('box'))).toBe(false)
    expect(isEscapeHandled(event, document.getElementById('other'))).toBe(true)
  })
})

describe('a transient layer inside another', () => {
  let outer, inner

  afterEach(() => {
    removeEscapeLayer(inner)
    removeEscapeLayer(outer)
  })

  const setup = (insideOuter = true) => {
    document.body.innerHTML =
      '<div id="box"><button id="opener"></button>' +
      `<div id="panel">${insideOuter ? '<button id="item"></button>' : ''}</div>` +
      `${insideOuter ? '' : '<button id="item"></button>'}</div>`

    outer = {
      close: vi.fn(() => removeEscapeLayer(outer)),
      popoverElement: document.getElementById('panel'),
      ariaTrigger: document.getElementById('opener')
    }
    inner = {
      close: vi.fn(() => {
        removeEscapeLayer(inner)
        inner.ariaTrigger = null
      }),
      popoverElement: null,
      ariaTrigger: document.getElementById('item'),
      transient: true
    }

    pushEscapeLayer(outer)
    pushEscapeLayer(inner)
    document.getElementById('item').focus()
  }

  it('closes both on one Escape and keeps the containers around open', () => {
    setup()

    const event = press()

    expect(inner.close).toHaveBeenCalledOnce()
    expect(outer.close).toHaveBeenCalledOnce()
    expect(document.activeElement.id).toBe('opener')
    expect(isEscapeHandled(event, document.getElementById('box'))).toBe(true)
  })

  it('closes only the transient layer when its trigger is outside the other', () => {
    setup(false)

    press()

    expect(inner.close).toHaveBeenCalledOnce()
    expect(outer.close).not.toHaveBeenCalled()
  })
})
