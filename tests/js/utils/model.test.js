// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import { blurOnFocusLeave, hasBlurModel, modelModifiers, wireModel } from '../../../resources/js/utils/model'
import { html } from '../alpine'

describe('wireModel', () => {
  it('reads the property and the modifiers of wire:model', () => {
    expect(wireModel(html('<input wire:model.live.debounce.500ms="name">'))).toEqual({
      name: 'name',
      modifier: 'live.debounce.500ms'
    })
    expect(wireModel(html('<input wire:model="name">'))).toEqual({ name: 'name', modifier: '' })
  })

  it('returns null without wire:model', () => {
    expect(wireModel(html('<input x-model="name">'))).toBeNull()
    expect(wireModel(null)).toBeNull()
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

  it('stops listening when its off is called', () => {
    const root = html('<div><input><button></button></div>')
    const [field, button] = root.children
    const onBlur = vi.fn()

    blurOnFocusLeave(root, field, onBlur)()
    button.dispatchEvent(new FocusEvent('focusout', { bubbles: true }))

    expect(onBlur).not.toHaveBeenCalled()
  })

  it('does nothing without a root or field', () => {
    expect(() => blurOnFocusLeave(null, null)()).not.toThrow()
  })
})

describe('modelModifiers', () => {
  it('syncs on input and never commits without live or lazy', () => {
    expect(modelModifiers('')).toEqual({ live: false, lazy: false, syncOn: 'input', commitOn: null, debounce: 150 })
    expect(modelModifiers(null).syncOn).toBe('input')
    expect(modelModifiers('blur').syncOn).toBe('blur')
  })

  it('reads live with its network modifiers', () => {
    expect(modelModifiers('live.debounce.500ms')).toMatchObject({ live: true, commitOn: null, debounce: 500 })
    expect(modelModifiers('live.debounce.1s').debounce).toBe(1000)
    expect(modelModifiers('live.debounce').debounce).toBe(150)
    expect(modelModifiers('live.blur')).toMatchObject({ live: true, syncOn: 'input', commitOn: 'blur' })
    expect(modelModifiers('blur.live')).toMatchObject({ syncOn: 'blur', commitOn: null })
  })

  it('reads lazy as a commit on change', () => {
    expect(modelModifiers('lazy')).toMatchObject({ live: false, lazy: true, syncOn: 'change', commitOn: 'change' })
  })
})
