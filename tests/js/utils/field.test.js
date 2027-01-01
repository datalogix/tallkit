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

const MESSAGE = `${dataKey('required-message')}="Fill in this field."`

function setup(control, { proxy = false, empty = true } = {}) {
  document.body.innerHTML = `<form><div>
    <input type="hidden">
    ${proxy ? `<input type="text" tabindex="-1" ${dataKey('required-proxy')}>` : ''}
    ${control}
  </div><input id="after" required></form>`

  const root = document.querySelector('div')
  const state = { empty }

  return { root, state, sync: requireValue(root, () => state.empty) }
}

describe('requireValue', () => {
  it('checks nothing while the control has no required message', () => {
    const { root, sync } = setup(`<button type="button" ${dataKey('control')}>Pick</button>`, { proxy: true })
    const proxy = root.querySelector(`[${dataKey('required-proxy')}]`)

    sync()
    expect([proxy.disabled, proxy.validity.valid]).toEqual([true, true])
  })

  it('leaves the custom validity of a control that is not required alone', () => {
    const { root, sync } = setup(`<input type="text" ${dataKey('control')}>`)
    const input = root.querySelector('input[type=text]')

    input.setCustomValidity('Its own message.')
    sync()
    expect(input.validationMessage).toBe('Its own message.')
  })

  it('puts the message on the visible text input', () => {
    const { root, state, sync } = setup(`<input type="text" ${dataKey('control')} ${MESSAGE}>`)
    const input = root.querySelector(`[${dataKey('control')}]`)

    sync()
    expect(input.validationMessage).toBe('Fill in this field.')
    state.empty = false
    sync()
    expect(input.validity.valid).toBe(true)
  })

  it('finds the text input inside a control wrapper', () => {
    const { root, sync } = setup(`<div ${dataKey('control')}><input type="text" ${dataKey('input')} ${MESSAGE}></div>`)

    sync()
    expect(root.querySelector(`[${dataKey('input')}]`).validationMessage).toBe('Fill in this field.')
  })

  it('follows the required message when an update adds or removes it', async () => {
    const { root, sync } = setup(`<button type="button" ${dataKey('control')}>Pick</button>`, { proxy: true })
    const proxy = root.querySelector(`[${dataKey('required-proxy')}]`)
    const button = root.querySelector('button')

    sync()
    button.setAttribute(dataKey('required-message'), 'Fill in this field.')
    await new Promise((resolve) => setTimeout(resolve))
    expect([proxy.disabled, proxy.validationMessage]).toEqual([false, 'Fill in this field.'])

    button.removeAttribute(dataKey('required-message'))
    await new Promise((resolve) => setTimeout(resolve))
    expect([proxy.disabled, proxy.validity.valid]).toEqual([true, true])
  })

  it('disables the proxy of a disabled control that is not a form element, and follows an update', async () => {
    const { root, sync } = setup(`<div role="combobox" ${dataKey('control')} ${MESSAGE} disabled></div>`, {
      proxy: true
    })
    const proxy = root.querySelector(`[${dataKey('required-proxy')}]`)
    const control = root.querySelector('[role=combobox]')

    sync()
    expect(proxy.disabled).toBe(true)

    control.removeAttribute('disabled')
    await new Promise((resolve) => setTimeout(resolve))
    expect(proxy.disabled).toBe(false)

    control.setAttribute('disabled', '')
    await new Promise((resolve) => setTimeout(resolve))
    expect(proxy.disabled).toBe(true)
  })

  it('names the proxy after its control while it has focus', () => {
    const { root } = setup(
      `<button type="button" ${dataKey('control')} ${MESSAGE} aria-labelledby="l" aria-describedby="e">Pick</button>`,
      { proxy: true }
    )
    const proxy = root.querySelector(`[${dataKey('required-proxy')}]`)

    proxy.setAttribute('aria-hidden', 'true')
    proxy.dispatchEvent(new FocusEvent('focusin', { bubbles: true }))
    expect([
      proxy.hasAttribute('aria-hidden'),
      proxy.getAttribute('aria-labelledby'),
      proxy.getAttribute('aria-describedby'),
      proxy.getAttribute('aria-invalid'),
      proxy.getAttribute('aria-required')
    ]).toEqual([false, 'l', 'e', 'true', 'true'])

    proxy.dispatchEvent(new FocusEvent('focusout', { bubbles: true }))
    expect([
      proxy.getAttribute('aria-hidden'),
      proxy.hasAttribute('aria-labelledby'),
      proxy.hasAttribute('aria-invalid'),
      proxy.hasAttribute('aria-required')
    ]).toEqual(['true', false, false, false])
  })

  it('lets the browser report the proxy, laid over the button, and marks the button', () => {
    const { root, state, sync } = setup(`<button type="button" ${dataKey('control')} ${MESSAGE}>Pick</button>`, {
      proxy: true
    })
    const proxy = root.querySelector(`[${dataKey('required-proxy')}]`)
    const button = root.querySelector('button')

    sync()
    expect(proxy.validationMessage).toBe('Fill in this field.')

    const event = new Event('invalid', { cancelable: true })
    proxy.dispatchEvent(event)

    expect(event.defaultPrevented).toBe(false)
    expect(proxy.style.pointerEvents).toBe('none')
    expect(button.getAttribute('aria-invalid')).toBe('true')

    proxy.focus()
    proxy.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }))
    expect(document.activeElement).toBe(button)

    state.empty = false
    sync()
    expect(proxy.validity.valid).toBe(true)
    expect(button.hasAttribute('aria-invalid')).toBe(false)

    button.disabled = true
    state.empty = true
    sync()
    expect(proxy.disabled).toBe(true)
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
