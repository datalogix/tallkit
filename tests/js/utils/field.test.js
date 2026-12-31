// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import {
  isClientInvalid,
  markInvalid,
  requireValue,
  setValidityMessage,
  typedError,
  unmarkInvalid
} from '../../../resources/js/utils/field'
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

describe('typedError', () => {
  it('marks a typed value wrong and clears only the marks it set', () => {
    document.body.innerHTML = '<input id="a"><input id="b" aria-invalid="true" data-invalid>'
    const [a, b] = document.querySelectorAll('input')

    typedError(a, 'Enter a valid date.')
    expect([a.validationMessage, a.getAttribute('aria-invalid'), a.hasAttribute('data-invalid')]).toEqual([
      'Enter a valid date.',
      'true',
      true
    ])
    typedError(a, null)
    expect([a.validity.valid, a.hasAttribute('aria-invalid')]).toEqual([true, false])

    typedError(b, 'Enter a valid date.')
    typedError(b, null)
    expect(b.getAttribute('aria-invalid')).toBe('true')
  })

  it('shares the custom validity with the required check, the typed message first', () => {
    document.body.innerHTML = '<input>'
    const input = document.querySelector('input')

    setValidityMessage(input, 'required', 'Fill in this field.')
    typedError(input, 'Enter a valid date.')
    expect(input.validationMessage).toBe('Enter a valid date.')
    typedError(input, null)
    expect(input.validationMessage).toBe('Fill in this field.')
    setValidityMessage(input, 'required', null)
    expect(input.validity.valid).toBe(true)
  })
})

describe('client marks', () => {
  afterEach(() => delete window.Livewire)

  it('keep aria-invalid through a Livewire morph and give it back to the server when cleared', async () => {
    const hooks = []

    window.Livewire = { hook: vi.fn((name, handler) => hooks.push([name, handler])) }

    vi.resetModules()
    const field = await import('../../../resources/js/utils/field')
    const morph = (el, toEl) =>
      hooks.filter(([name]) => name === 'morph.updating').forEach(([, handler]) => handler({ el, toEl }))

    document.body.innerHTML = '<input id="a">'
    const input = document.querySelector('input')

    field.typedError(input, 'Enter a valid date.')

    const plain = document.createElement('input')
    morph(input, plain)
    expect([plain.getAttribute('aria-invalid'), plain.hasAttribute('data-invalid')]).toEqual(['true', true])
    expect(field.isClientInvalid(input)).toBe(true)

    const flagged = document.createElement('input')
    flagged.setAttribute('aria-invalid', 'true')
    morph(input, flagged)
    expect(field.isClientInvalid(input)).toBe(false)

    field.typedError(input, null)
    expect(input.getAttribute('aria-invalid')).toBe('true')

    expect(hooks.filter(([name]) => name === 'morph.updating')).toHaveLength(1)
  })

  it('are counted per check', () => {
    document.body.innerHTML = '<input>'
    const input = document.querySelector('input')

    markInvalid(input, 'typed')
    markInvalid(input, 'required')
    unmarkInvalid(input, 'typed')
    expect(isClientInvalid(input)).toBe(true)
    unmarkInvalid(input, 'required')
    expect([isClientInvalid(input), input.hasAttribute('aria-invalid')]).toEqual([false, false])
  })
})
