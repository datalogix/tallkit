// @vitest-environment happy-dom
import { beforeAll, describe, expect, it, vi } from 'vitest'
import { installTooltips, tooltip } from '../../resources/js/tooltip'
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

describe('tooltip descriptions', () => {
  it('leave the script tag that carries the tooltip defaults alone', () => {
    document.body.innerHTML = `<script ${dataKey('tooltip')}='{"delay":100}'></script><button ${dataKey('tooltip')}="Save">x</button>`

    tooltip.refresh()

    const script = document.querySelector('script')

    expect(script.hasAttribute('aria-describedby')).toBe(false)
    expect(script.hasAttribute(dataKey('tooltip-id'))).toBe(false)
    expect(document.querySelector('button').hasAttribute('aria-describedby')).toBe(true)
  })
})

describe('tooltip kbd', () => {
  it('shows the key names the server translated for the platform', () => {
    document.body.innerHTML = `<button id="save" ${dataKey('tooltip')}="Save" ${dataKey('tooltip-kbd')}="mod.space" ${dataKey('tooltip-kbd-keys')}='{"apple":"⌘Espaço","other":"Ctrl Espaço"}'>x</button>`
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab' }))
    document.getElementById('save').focus()

    expect(document.querySelector(`[${dataKey('tooltip-panel-kbd')}]`).textContent).toBe('Ctrl Espaço')
  })
})
