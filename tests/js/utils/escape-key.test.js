// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from 'vitest'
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
