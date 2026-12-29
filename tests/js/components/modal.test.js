// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { modal } from '../../../resources/js/components/modal'
import { pushEscapeLayer, removeEscapeLayer } from '../../../resources/js/utils/escape-key'
import { fakeAlpine, html, mount } from '../alpine'

describe('modal Escape', () => {
  let alpine, dialog, layer

  beforeEach(() => {
    alpine = fakeAlpine()
    dialog = html('<dialog><button id="first"></button><input id="field"></dialog>')
    mount(modal({ name: 'm' }), dialog)
    dialog.close = vi.fn()
  })

  afterEach(() => removeEscapeLayer(layer))

  const press = (target) => {
    const event = new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true })
    target.dispatchEvent(event)
    alpine.binding(dialog, '@keydown.escape')(event)
    return event
  }

  it('closes on the Escape that only closed a tooltip inside it', () => {
    const first = document.getElementById('first')
    layer = { close: () => (layer.ariaTrigger = null), popoverElement: null, ariaTrigger: first, transient: true }
    pushEscapeLayer(layer)

    press(first)

    expect(dialog.close).toHaveBeenCalledOnce()
  })

  it('stays open on the Escape that closed a nested layer', () => {
    const first = document.getElementById('first')
    layer = { close: () => {}, popoverElement: null, ariaTrigger: first }
    pushEscapeLayer(layer)

    press(first)

    expect(dialog.close).not.toHaveBeenCalled()
  })

  it('stays open on the Escape a nested control took', () => {
    const field = document.getElementById('field')
    field.addEventListener('keydown', (event) => event.preventDefault())

    press(field)

    expect(dialog.close).not.toHaveBeenCalled()
  })

  it('closes on a plain Escape', () => {
    const event = press(document.getElementById('field'))

    expect(event.defaultPrevented).toBe(true)
    expect(dialog.close).toHaveBeenCalledOnce()
  })
})
