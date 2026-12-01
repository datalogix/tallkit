// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { menuItem } from '../../../resources/js/mixins/menu-item'
import { fakeAlpine, html, mount } from '../alpine'

let alpine

beforeEach(() => {
  alpine = fakeAlpine()
})

afterEach(() => {
  delete window.Alpine
})

function setup(checked, type, group) {
  const root = html('<button value="b"></button>')
  const data = menuItem(checked, type)

  if (group) Object.assign(data, { menuGroup: true, value: group.value })

  return { root, data: mount(data, root) }
}

describe('menuItem', () => {
  it('toggles a checkbox on its own', () => {
    const { root, data } = setup(false, 'checkbox')

    root.click()
    expect(data.isChecked()).toBe(true)

    root.click()
    expect(data.isChecked()).toBe(false)
  })

  it('keeps a radio on when clicked again', () => {
    const { root, data } = setup(false, 'radio')

    root.click()
    root.click()

    expect(data.isChecked()).toBe(true)
  })

  it('binds the checked state to data-checked and aria-checked', () => {
    const { root, data } = setup(true, 'checkbox')

    expect(alpine.binding(root, ':data-checked')()).toBe(true)
    expect(alpine.binding(root, ':aria-checked')()).toBe('true')

    data.toggle()
    expect(alpine.binding(root, ':aria-checked')()).toBe('false')
  })

  it('sets the group value from a radio', () => {
    const { data } = setup(false, 'radio', { value: 'a' })

    expect(data.isChecked()).toBe(false)

    data.toggle()
    data.toggle()
    expect(data.value).toBe('b')
    expect(data.isChecked()).toBe(true)
  })

  it('sets and clears the group value from a single checkbox', () => {
    const { data } = setup(false, 'checkbox', { value: null })

    data.toggle()
    expect(data.value).toBe('b')

    data.toggle()
    expect(data.value).toBeNull()
  })

  it('adds and removes its value from an array group', () => {
    const { data } = setup(false, 'checkbox', { value: ['a'] })

    data.toggle()
    expect(data.value).toEqual(['a', 'b'])
    expect(data.isChecked()).toBe(true)

    data.toggle()
    expect(data.value).toEqual(['a'])
  })

  it('compares group values loosely', () => {
    const root = html('<button value="1"></button>')
    const data = mount(Object.assign(menuItem(false, 'checkbox'), { menuGroup: true, value: [1] }), root)

    expect(data.isChecked()).toBe(true)
  })
})
