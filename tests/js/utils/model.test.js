// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import { blurOnFocusLeave, getWireModelInfo, hasBlurModel } from '../../../resources/js/utils/model'
import { html } from '../alpine'

describe('getWireModelInfo', () => {
  it('reads the property and the modifiers of wire:model', () => {
    expect(getWireModelInfo(html('<input wire:model.live.debounce.500ms="name">'))).toEqual({
      name: 'name',
      modifier: 'live.debounce.500ms'
    })
    expect(getWireModelInfo(html('<input wire:model="name">'))).toEqual({ name: 'name', modifier: '' })
  })

  it('returns null without wire:model', () => {
    expect(getWireModelInfo(html('<input x-model="name">'))).toBeNull()
    expect(getWireModelInfo(null)).toBeNull()
  })
})

describe('hasBlurModel', () => {
  it('detects a blur modifier on wire:model or x-model', () => {
    expect(hasBlurModel(html('<input wire:model.blur="name">'))).toBe(true)
    expect(hasBlurModel(html('<input x-model.blur="name">'))).toBe(true)
    expect(hasBlurModel(html('<input wire:model.live="name">'))).toBe(false)
    expect(hasBlurModel(html('<input x-on:blur="save">'))).toBe(false)
    expect(hasBlurModel(null)).toBe(false)
  })
})

describe('blurOnFocusLeave', () => {
  it('blurs the field when focus leaves the root from another element', () => {
    const root = html('<div><input id="field"><button id="inner"></button></div><button id="outer"></button>')
    const field = document.getElementById('field')
    const inner = document.getElementById('inner')
    const outer = document.getElementById('outer')
    const onBlur = vi.fn()

    blurOnFocusLeave(root, field, onBlur)

    field.dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: outer }))
    inner.dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: field }))
    expect(onBlur).not.toHaveBeenCalled()

    inner.dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: outer }))
    inner.dispatchEvent(new FocusEvent('focusout', { bubbles: true }))
    expect(onBlur).toHaveBeenCalledTimes(2)
  })

  it('dispatches blur on the field by default', () => {
    const root = html('<div><input><button></button></div>')
    const [field, button] = root.children
    const blur = vi.fn()

    field.addEventListener('blur', blur)
    blurOnFocusLeave(root, field)
    button.dispatchEvent(new FocusEvent('focusout', { bubbles: true }))

    expect(blur).toHaveBeenCalledOnce()
  })

  it('does nothing without a root or field', () => {
    expect(() => blurOnFocusLeave(null, null)).not.toThrow()
  })
})
