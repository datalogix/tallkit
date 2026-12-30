// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import { requireValue } from '../../../resources/js/utils/field'
import { dataKey } from '../../../resources/js/utils/naming'

function setup(control, { proxy = false, message = 'Fill in this field.' } = {}) {
  document.body.innerHTML = `<form><div>
    <input type="hidden" ${message ? `${dataKey('required-message')}="${message}"` : ''}>
    ${proxy ? `<input type="text" tabindex="-1" ${dataKey('required-proxy')}>` : ''}
    ${control}
  </div><input id="after" required></form>`

  const root = document.querySelector('div')

  return { root, sync: requireValue(root, root.querySelector('input[type=hidden]')) }
}

describe('requireValue', () => {
  it('does nothing without the message rendered for a required field', () => {
    expect(setup('<input data-tallkit-control>', { message: '' }).sync).toBe(null)
  })

  it('puts the message on the visible text input', () => {
    const { root, sync } = setup(`<input type="text" ${dataKey('control')}>`)
    const input = root.querySelector(`[${dataKey('control')}]`)

    sync(true)
    expect(input.validationMessage).toBe('Fill in this field.')
    sync(false)
    expect(input.validity.valid).toBe(true)
  })

  it('finds the text input inside a control wrapper', () => {
    const { root, sync } = setup(`<div ${dataKey('control')}><input type="text" ${dataKey('input')}></div>`)

    sync(true)
    expect(root.querySelector(`[${dataKey('input')}]`).validationMessage).toBe('Fill in this field.')
  })

  it('validates a proxy for a button and sends the focus to the button', () => {
    vi.useFakeTimers()

    const { root, sync } = setup(`<button type="button" ${dataKey('control')}>Pick</button>`, { proxy: true })
    const proxy = root.querySelector(`[${dataKey('required-proxy')}]`)
    const button = root.querySelector('button')

    sync(true)
    expect(proxy.validationMessage).toBe('Fill in this field.')

    const event = new Event('invalid', { cancelable: true })
    proxy.dispatchEvent(event)
    vi.runAllTimers()

    expect(event.defaultPrevented).toBe(true)
    expect(button.getAttribute('aria-invalid')).toBe('true')
    expect(document.activeElement).toBe(button)

    sync(false)
    expect(proxy.validity.valid).toBe(true)
    expect(button.hasAttribute('aria-invalid')).toBe(false)

    button.disabled = true
    sync(true)
    expect(proxy.disabled).toBe(true)

    vi.useRealTimers()
  })
})
