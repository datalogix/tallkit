// @vitest-environment happy-dom
import { beforeAll, describe, expect, it } from 'vitest'
import { markInvalid, unmarkInvalid } from '../../../resources/js/utils/field'
import { installIgnoredFieldSync } from '../../../resources/js/utils/livewire'
import { dataKey } from '../../../resources/js/utils/naming'

const hooks = []

beforeAll(() => {
  window.Livewire = { hook: (name, handler) => name === 'morph.updating' && hooks.push(handler) }
  installIgnoredFieldSync()
})

const html = (markup) => {
  const template = document.createElement('template')
  template.innerHTML = markup.trim()
  return template.content.firstElementChild
}

const morph = (el, toEl) => hooks.forEach((hook) => hook({ el, toEl }))

describe('installIgnoredFieldSync', () => {
  it('syncs an ignored element and its descendants with an id', () => {
    const el = html('<div wire:ignore><input id="a"></div>')
    const toEl = html('<div wire:ignore data-invalid><input id="a" aria-invalid="true" disabled></div>')

    morph(el, toEl)

    expect(el.hasAttribute('data-invalid')).toBe(true)
    expect(el.querySelector('input').getAttribute('aria-invalid')).toBe('true')
    expect(el.querySelector('input').disabled).toBe(true)
  })

  it('syncs aria-readonly, which a combobox reads to refuse changes', () => {
    const el = html('<div wire:ignore><div id="a" role="combobox"></div></div>')

    morph(el, html('<div wire:ignore><div id="a" role="combobox" aria-readonly="true"></div></div>'))
    expect(el.querySelector('#a').getAttribute('aria-readonly')).toBe('true')

    morph(el, html('<div wire:ignore><div id="a" role="combobox"></div></div>'))
    expect(el.querySelector('#a').hasAttribute('aria-readonly')).toBe(false)
  })

  it('syncs only itself on a control ignored on itself', () => {
    const control = dataKey('control')
    const el = html(`<div wire:ignore.self ${control} data-invalid><input id="a" readonly></div>`)
    const toEl = html(`<div wire:ignore.self ${control} disabled><input id="a"></div>`)

    morph(el, toEl)

    expect(el.hasAttribute('data-invalid')).toBe(false)
    expect(el.hasAttribute('disabled')).toBe(true)
    expect(el.querySelector('input').readOnly).toBe(true)
  })

  it('leaves other elements ignored on themselves', () => {
    const el = html('<div wire:ignore.self data-invalid></div>')

    morph(el, html('<div wire:ignore.self></div>'))

    expect(el.hasAttribute('data-invalid')).toBe(true)
  })

  it('keeps a mark set in the browser and notes the server error under it', () => {
    const el = html('<div wire:ignore><input id="a"></div>')
    const input = el.querySelector('input')

    markInvalid(input, 'typed')
    morph(el, html('<div wire:ignore><input id="a"></div>'))
    expect(input.getAttribute('aria-invalid')).toBe('true')

    morph(el, html('<div wire:ignore><input id="a" aria-invalid="true" data-invalid></div>'))
    unmarkInvalid(input, 'typed')
    expect(input.getAttribute('aria-invalid')).toBe('true')
  })
})
