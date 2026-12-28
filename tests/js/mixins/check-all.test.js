// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { checkAll } from '../../../resources/js/mixins/check-all'
import { fakeAlpine, mount } from '../alpine'

beforeEach(() => {
  fakeAlpine()
})

afterEach(() => {
  vi.useRealTimers()
  delete window.Alpine
  delete window.Livewire
})

function setup(items, { type = 'checkbox', group } = {}) {
  document.body.innerHTML = `<form>
    <div data-tallkit-check-all><input type="${type}" data-tallkit-${type}></div>
    ${items}
  </form>`

  const root = document.querySelector('[data-tallkit-check-all]')
  const data = mount(checkAll(type, group), root)

  return { data, all: data.all, items: Array.from(document.querySelectorAll('form > input')) }
}

function change(input, checked) {
  input.checked = checked
  input.dispatchEvent(new Event('change', { bubbles: true }))
}

const THREE = '<input type="checkbox" data-tallkit-checkbox>'.repeat(3)

describe('checkAll', () => {
  it('checks and unchecks every item', () => {
    const { all, items } = setup(THREE)
    const changes = vi.fn()
    const inputs = vi.fn()

    items[0].addEventListener('change', changes)
    items[0].addEventListener('input', inputs)
    change(items[0], true)
    changes.mockClear()

    change(all, true)
    expect(items.every((item) => item.checked)).toBe(true)
    expect(changes).not.toHaveBeenCalled()

    change(all, false)
    expect(items.some((item) => item.checked)).toBe(false)
    expect(changes).toHaveBeenCalledOnce()
    expect(inputs).toHaveBeenCalledOnce()
  })

  it('follows the items: all, some or none checked', () => {
    const { all, items } = setup(THREE)

    change(items[0], true)
    expect([all.checked, all.indeterminate]).toEqual([false, true])

    items.forEach((item) => change(item, true))
    expect([all.checked, all.indeterminate]).toEqual([true, false])

    items.forEach((item) => change(item, false))
    expect([all.checked, all.indeterminate]).toEqual([false, false])
  })

  it('skips disabled items and items of a group', () => {
    const { all, items } = setup(
      '<input type="checkbox" data-tallkit-checkbox>' +
        '<input type="checkbox" data-tallkit-checkbox disabled>' +
        '<input type="checkbox" data-tallkit-checkbox data-tallkit-checkbox-group="g">'
    )

    change(all, true)

    expect(items.map((item) => item.checked)).toEqual([true, false, false])
  })

  it('controls only its group, anywhere in the page', () => {
    const { all, items } = setup(
      '<input type="checkbox" data-tallkit-checkbox data-tallkit-checkbox-group="g">' +
        '<input type="checkbox" data-tallkit-checkbox>',
      { group: 'g' }
    )

    change(all, true)

    expect(items.map((item) => item.checked)).toEqual([true, false])
  })

  it('has no indeterminate state for switches', () => {
    const { all, items } = setup('<input type="checkbox" data-tallkit-switch>'.repeat(2), { type: 'switch' })

    change(items[0], true)

    expect([all.checked, all.indeterminate]).toEqual([false, false])
  })

  it('updates after a form reset', () => {
    vi.useFakeTimers()

    const { all, items } = setup(THREE)

    items.forEach((item) => change(item, true))
    all.form.reset()
    vi.runAllTimers()

    expect(all.checked).toBe(false)
  })

  it('updates after a Livewire commit succeeds', () => {
    const off = vi.fn()
    let commit

    window.Livewire = {
      hook: vi.fn((name, handler) => {
        commit = handler
        return off
      })
    }

    const { data, all, items } = setup(THREE)

    items.forEach((item) => (item.checked = true))
    commit({ succeed: (callback) => callback() })
    expect(all.checked).toBe(true)

    data.destroy()
    expect(off).toHaveBeenCalledOnce()
    expect(window.Alpine.release).toHaveBeenCalled()
  })

  it('stops listening on destroy', () => {
    const { data, all, items } = setup(THREE)

    data.destroy()
    change(all, true)

    expect(items.some((item) => item.checked)).toBe(false)
  })

  it('does nothing without its own box', () => {
    document.body.innerHTML = '<div></div>'

    const data = mount(checkAll('checkbox'), document.body.firstElementChild)

    expect(data.all).toBeNull()
    expect(() => data.updateState()).not.toThrow()
  })
})
