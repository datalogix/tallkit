// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { tree } from '../../../resources/js/components/tree'
import { label } from '../../../resources/js/components/label'
import { fakeAlpine, html, mount } from '../alpine'

const item = (value, label, children = '', attrs = '') =>
  `<li role="treeitem" tabindex="-1" data-tallkit-tree-item="${value}" ${children ? 'aria-expanded="false"' : ''} ${attrs}>` +
  `<div data-tallkit-tree-row><span data-tallkit-tree-toggle></span><span data-tallkit-tree-label>${label}</span></div>` +
  (children ? `<ul role="group" hidden>${children}</ul>` : '') +
  '</li>'

const markup =
  '<div><ul role="tree">' +
  item(
    'users',
    'Users',
    item('view', 'View') + item('edit', 'Edit') + item('delete', 'Delete', '', 'aria-disabled="true"')
  ) +
  item('reports', 'Reports', item('sales', 'Sales', item('export', 'Export'))) +
  item('settings', 'Settings') +
  '</ul></div>'

function setup(options = {}) {
  const root = html(markup)
  const watchers = []
  const data = tree(options)

  data.$watch = vi.fn((key, callback) => watchers.push(callback))
  data.$wire = undefined
  mount(data, root)

  // Stands in for Alpine's reactivity: a new value runs the watchers.
  let current = data.value
  Object.defineProperty(data, 'value', {
    get: () => current,
    set: (value) => {
      current = value
      watchers.forEach((callback) => callback())
    }
  })

  const set = (value) => (data.value = value)
  const el = (value) => root.querySelector(`[data-tallkit-tree-item="${value}"]`)
  const key = (target, k, extra = {}) =>
    target.dispatchEvent(new KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true, ...extra }))

  return { root, data, set, el, key }
}

const emitted = (root, name) => {
  const events = []
  root.addEventListener(name, (event) => events.push(event.detail))
  return events
}

describe('tree', () => {
  beforeEach(() => {
    fakeAlpine()
    window.MutationObserver = class {
      observe() {}
      disconnect() {}
    }
  })

  it('gives the first visible item the tab stop', () => {
    const { el } = setup()

    expect(el('users').getAttribute('tabindex')).toBe('0')
    expect(el('view').getAttribute('tabindex')).toBe('-1')
  })

  it('moves with the arrows, opens with right and goes back with left', () => {
    const { el, key } = setup()

    el('users').focus()
    key(el('users'), 'ArrowRight')
    expect(el('users').getAttribute('aria-expanded')).toBe('true')
    expect(el('users').querySelector('[role=group]').hidden).toBe(false)

    key(el('users'), 'ArrowRight')
    expect(document.activeElement).toBe(el('view'))

    key(el('view'), 'ArrowDown')
    expect(document.activeElement).toBe(el('edit'))
    expect(el('edit').getAttribute('tabindex')).toBe('0')

    key(el('edit'), 'ArrowLeft')
    expect(document.activeElement).toBe(el('users'))

    key(el('users'), 'ArrowLeft')
    expect(el('users').getAttribute('aria-expanded')).toBe('false')

    key(el('users'), 'End')
    expect(document.activeElement).toBe(el('settings'))

    key(el('settings'), 'Home')
    expect(document.activeElement).toBe(el('users'))
  })

  it('swaps left and right in rtl', () => {
    const { el, key, root } = setup()

    root.setAttribute('dir', 'rtl')
    document.documentElement.setAttribute('dir', 'rtl')
    key(el('users'), 'ArrowLeft')
    expect(el('users').getAttribute('aria-expanded')).toBe('true')
    document.documentElement.removeAttribute('dir')
  })

  it('expands the siblings with * and finds items by typing', () => {
    const { el, key } = setup()

    key(el('users'), '*')
    expect(el('users').getAttribute('aria-expanded')).toBe('true')
    expect(el('reports').getAttribute('aria-expanded')).toBe('true')

    key(el('users'), 's')
    expect(document.activeElement).toBe(el('sales'))
    key(el('sales'), 's')
    expect(document.activeElement).toBe(el('settings'))
  })

  it('checks the leaves under an item and works the parents out', () => {
    const { root, data, el, key } = setup({ checkable: true, value: ['view'] })
    const checked = emitted(root, 'checked')

    expect(el('users').getAttribute('aria-checked')).toBe('mixed')
    expect(el('view').getAttribute('aria-checked')).toBe('true')

    key(el('reports'), ' ')
    expect(data.value).toEqual(['view', 'export'])
    expect(el('reports').getAttribute('aria-checked')).toBe('true')
    expect(el('sales').getAttribute('aria-checked')).toBe('true')

    // The disabled leaf keeps its state: the parent checks the others and stays mixed.
    key(el('users'), 'Enter')
    expect(data.value.sort()).toEqual(['edit', 'export', 'view'])
    expect(el('users').getAttribute('aria-checked')).toBe('mixed')

    key(el('users'), ' ')
    expect(data.value).toEqual(['export'])

    key(el('delete'), ' ')
    expect(data.value).toEqual(['export'])
    expect(checked.at(-1)).toEqual({ value: ['export'] })
  })

  it('follows the model', () => {
    const { set, el } = setup({ checkable: true })

    set(['view', 'edit', 'delete'])
    expect(el('users').getAttribute('aria-checked')).toBe('true')
  })

  it('selects one item, opening its ancestors on load', () => {
    const { root, data, el } = setup({ selectable: true, value: 'export' })
    const selected = emitted(root, 'selected')

    expect(el('reports').getAttribute('aria-expanded')).toBe('true')
    expect(el('sales').getAttribute('aria-expanded')).toBe('true')
    expect(el('export').getAttribute('aria-selected')).toBe('true')
    expect(el('export').getAttribute('tabindex')).toBe('0')

    el('settings').querySelector('[data-tallkit-tree-label]').click()
    expect(data.value).toBe('settings')
    expect(selected).toEqual([{ value: 'settings' }])
    expect(el('settings').getAttribute('aria-selected')).toBe('true')
    expect(el('export').getAttribute('aria-selected')).toBe('false')
  })

  it('toggles a parent on click without selection and on its chevron', () => {
    const { root, el } = setup({ selectable: true })
    const toggled = emitted(root, 'toggled')

    el('users').querySelector('[data-tallkit-tree-label]').click()
    expect(el('users').getAttribute('aria-expanded')).toBe('false')

    el('users').querySelector('[data-tallkit-tree-toggle]').click()
    expect(el('users').getAttribute('aria-expanded')).toBe('true')
    expect(toggled).toEqual([{ value: 'users', expanded: true }])
  })

  it('keeps the open items under its persist key', () => {
    localStorage.clear()
    const first = setup({ persist: 'files' })

    first.key(first.el('reports'), 'ArrowRight')
    expect(JSON.parse(localStorage.getItem('tallkit.tree.files'))).toEqual(['reports'])

    const second = setup({ persist: 'files' })
    expect(second.el('reports').getAttribute('aria-expanded')).toBe('true')
    expect(second.el('users').getAttribute('aria-expanded')).toBe('false')
  })

  it('opens every parent with expanded', () => {
    const { el } = setup({ expanded: true })

    expect(el('sales').getAttribute('aria-expanded')).toBe('true')
  })

  it('keeps state through a Livewire morph, but not aria-expanded on an item that lost its children', () => {
    const hooks = []
    window.Livewire = { hook: (name, handler) => name === 'morph.updating' && hooks.push(handler) }

    try {
      const { el, key } = setup({ checkable: true })
      const morph = (from, attributes = {}) => {
        const toEl = from.cloneNode(false)
        ;[...toEl.attributes].forEach((attribute) => toEl.removeAttribute(attribute.name))
        toEl.setAttribute('role', 'treeitem')
        Object.entries(attributes).forEach(([name, value]) => toEl.setAttribute(name, value))
        hooks.forEach((hook) => hook({ el: from, toEl }))
        return toEl
      }

      key(el('users'), 'ArrowRight')

      expect(morph(el('users'), { 'aria-expanded': 'false' }).getAttribute('aria-expanded')).toBe('true')

      const leaf = morph(el('users'))
      expect(leaf.hasAttribute('aria-expanded')).toBe(false)
      expect(leaf.getAttribute('aria-checked')).toBe('false')
    } finally {
      delete window.Livewire
    }
  })

  it('focuses the current item when its span label is clicked', () => {
    const root = html(
      '<div><span id="t-tree-label">Permissions</span>' +
        markup.replace('<ul role="tree">', '<ul role="tree" id="t-tree" aria-labelledby="t-tree-label">') +
        '</div>'
    )
    const data = tree()
    data.$watch = vi.fn()
    mount(data, root.querySelector('div'))
    const caption = root.querySelector('#t-tree-label')
    // fakeAlpine runs the handler with the element as `this`.
    caption.$el = caption
    mount(label(), caption)

    data.setCurrent(root.querySelector('[data-tallkit-tree-item="reports"]'))
    caption.click()

    expect(document.activeElement?.getAttribute('data-tallkit-tree-item')).toBe('reports')

    data.destroy()
    document.activeElement.blur()
    caption.click()

    expect(document.activeElement).toBe(document.body)
  })
})
