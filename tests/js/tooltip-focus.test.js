// @vitest-environment happy-dom
import { beforeAll, describe, expect, it, vi } from 'vitest'
import { installTooltips } from '../../resources/js/tooltip'
import { dataKey } from '../../resources/js/utils/naming'

const shown = vi.fn()

beforeAll(() => {
  HTMLElement.prototype.showPopover = function () {
    shown(this)
    this.setAttribute('data-test-open', '')
  }
  HTMLElement.prototype.hidePopover = function () {
    this.removeAttribute('data-test-open')
  }
  const matches = Element.prototype.matches
  Element.prototype.matches = function (selector) {
    return selector === ':popover-open' ? this.hasAttribute('data-test-open') : matches.call(this, selector)
  }
  globalThis.ResizeObserver ??= class {
    observe() {}
    disconnect() {}
  }
  installTooltips()
})

const scene = () => {
  document.body.innerHTML = `<button id="open">Open</button><button id="close" ${dataKey('tooltip')}="Close">x</button>`
  shown.mockClear()
}

describe('tooltip on focus', () => {
  it('opens when the keyboard moves the focus', () => {
    scene()
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab' }))
    document.getElementById('close').focus()

    expect(shown).toHaveBeenCalled()
  })

  it('stays closed when a script moves the focus after a click', () => {
    scene()
    document
      .getElementById('open')
      .dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, pointerType: 'mouse' }))
    document.getElementById('close').focus()

    expect(shown).not.toHaveBeenCalled()
  })
})
