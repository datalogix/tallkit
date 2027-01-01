// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { sortableList } from '../../../resources/js/components/sortable-list'
import { fakeAlpine, html, mount } from '../alpine'

const texts = {
  grabbed: ':name grabbed, :position of :total',
  moved: ':name moved, :position of :total',
  dropped: ':name dropped, :position of :total',
  cancelled: ':name back, :position of :total'
}

const row = (key) =>
  `<div data-tallkit-sortable-item="${key}" data-tallkit-sortable-name="Row ${key}"><button data-tallkit-sortable-handle aria-pressed="false"></button></div>`

const BLOCK = '<!--[if BLOCK]><![endif]-->'
const END = '<!--[if ENDBLOCK]><![endif]-->'
// As Livewire renders a @foreach: markers around the loop and around each iteration.
const loop = (keys) => `${BLOCK}${keys.map((key) => `${BLOCK}\n${row(key)}\n${END}`).join('')}${END}`
const shape = (root) =>
  Array.from(root.childNodes)
    .map((node) => {
      if (node.nodeType === Node.COMMENT_NODE) return node.textContent.includes('ENDBLOCK') ? ')' : '('

      return node.nodeType === Node.ELEMENT_NODE ? (node.getAttribute('data-tallkit-sortable-item') ?? '-') : ''
    })
    .join('')

function setup(markup = ['a', 'b', 'c'].map(row).join(''), options = {}) {
  const root = html(`<div>${markup}</div>`)
  const data = sortableList({ texts, ...options })

  data.$watch = vi.fn()
  mount(data, root)

  const handle = (key) => root.querySelector(`[data-tallkit-sortable-item="${key}"] button`)
  // Each press flushes the live region, as a user's pauses between keys do.
  const key = (k, target, extra = {}) => {
    target.dispatchEvent(new KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true, ...extra }))
    vi.runAllTimers()
  }
  const sorted = []
  root.addEventListener('sorted', (event) => sorted.push(event.detail))

  return { root, data, handle, key, sorted }
}

const announced = () => document.querySelector('[data-tallkit-announcer]')?.textContent

describe('sortable list', () => {
  beforeEach(() => {
    fakeAlpine()
    vi.useFakeTimers()
    vi.runAllTimers()
  })

  it('grabs, moves and drops a row with the keyboard', () => {
    const { data, handle, key, sorted } = setup()

    handle('a').focus()
    key(' ', handle('a'))
    expect(handle('a').getAttribute('aria-pressed')).toBe('true')
    expect(announced()).toBe('Row a grabbed, 1 of 3')

    key('ArrowDown', handle('a'))
    key('ArrowDown', handle('a'))
    key('ArrowDown', handle('a'))
    expect(data.order()).toEqual(['b', 'c', 'a'])
    expect(document.activeElement).toBe(handle('a'))
    expect(sorted).toEqual([])

    key('Enter', handle('a'))
    expect(announced()).toBe('Row a dropped, 3 of 3')
    expect(handle('a').getAttribute('aria-pressed')).toBe('false')
    expect(sorted).toEqual([{ item: 'a', position: 2, order: ['b', 'c', 'a'] }])
    expect(data.value).toEqual(['b', 'c', 'a'])
  })

  it('puts the row back on escape', () => {
    const { data, handle, key, sorted } = setup()

    key(' ', handle('b'))
    key('ArrowUp', handle('b'))
    key('Escape', handle('b'))

    expect(data.order()).toEqual(['a', 'b', 'c'])
    expect(announced()).toBe('Row b back, 2 of 3')
    expect(sorted).toEqual([])
  })

  it('drops without an event when the row did not move', () => {
    const { handle, key, sorted } = setup()

    key(' ', handle('b'))
    key(' ', handle('b'))

    expect(sorted).toEqual([])
  })

  it('moves at once with alt and the arrows', () => {
    const { data, handle, key, sorted } = setup()

    key('ArrowUp', handle('c'), { altKey: true })

    expect(data.order()).toEqual(['a', 'c', 'b'])
    expect(announced()).toBe('Row c moved, 2 of 3')
    expect(sorted).toEqual([{ item: 'c', position: 1, order: ['a', 'c', 'b'] }])

    key('ArrowUp', handle('a'), { altKey: true })
    expect(sorted).toHaveLength(1)
  })

  it('ignores the arrows on a row not grabbed', () => {
    const { data, handle, key } = setup()

    key('ArrowDown', handle('a'))

    expect(data.order()).toEqual(['a', 'b', 'c'])
  })

  it('drops the grabbed row when the focus leaves it', () => {
    const { root, handle, key, sorted } = setup()

    key(' ', handle('a'))
    key('ArrowDown', handle('a'))
    handle('a').dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: document.body }))

    expect(sorted).toEqual([{ item: 'a', position: 1, order: ['b', 'a', 'c'] }])
    expect(root.querySelector('[aria-pressed=true]')).toBeNull()
  })

  it('reports a drag by its key', () => {
    const { root, data, sorted } = setup()

    root.append(root.firstElementChild)
    data.sorted('a')

    expect(sorted).toEqual([{ item: 'a', position: 2, order: ['b', 'c', 'a'] }])
  })

  it('moves a row with its Livewire loop markers, so the morph has nothing to repair', () => {
    const { root, data, handle, key } = setup(loop(['a', 'b', 'c']))

    handle('a').focus()
    key('ArrowDown', handle('a'), { altKey: true })
    expect(shape(root)).toBe('((b)(a)(c))')
    expect(document.activeElement).toBe(handle('a'))

    key(' ', handle('a'))
    key('ArrowDown', handle('a'))
    expect(shape(root)).toBe('((b)(c)(a))')
    key('Escape', handle('a'))
    expect(shape(root)).toBe('((b)(a)(c))')

    key('ArrowUp', handle('a'), { altKey: true })
    expect(shape(root)).toBe('((a)(b)(c))')
    expect(data.order()).toEqual(['a', 'b', 'c'])
    expect(document.activeElement).toBe(handle('a'))
  })

  it('puts the loop markers back after a drag', async () => {
    const { root, data, sorted } = setup(`${BLOCK}<input type="hidden">${END}${loop(['a', 'b', 'c'])}`)

    root.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }))
    // Sortable moves the row alone, then x-sort appends the first ENDBLOCK it finds.
    const c = root.querySelector('[data-tallkit-sortable-item="c"]')
    root.querySelector('[data-tallkit-sortable-item="a"]').before(c)
    data.sorted('c')
    root.append(Array.from(root.childNodes).find((node) => node.textContent === '[if ENDBLOCK]><![endif]'))
    await Promise.resolve()

    expect(shape(root)).toBe('(-)((c)(a)(b))')
    expect(sorted).toEqual([{ item: 'c', position: 0, order: ['c', 'a', 'b'] }])
  })

  it('gives the focus back to the grip when a Livewire update moved the rows', () => {
    const hooks = {}
    window.Livewire = { hook: (name, callback) => ((hooks[name] = callback), () => delete hooks[name]) }

    try {
      const { root, handle, data } = setup(loop(['a', 'b', 'c']))

      handle('b').focus()
      hooks.morph({ el: document.body })
      root.append(root.querySelector('[data-tallkit-sortable-item="b"]'))
      handle('b').blur()
      hooks.morphed({ el: document.body })
      expect(document.activeElement).toBe(handle('b'))

      data.destroy()
      expect(hooks).toEqual({})
    } finally {
      delete window.Livewire
    }
  })

  it('keeps rows without a key in their place and counts only the sortable rows', async () => {
    const fixed = '<div data-fixed><button></button></div>'
    const { root, data, handle, key, sorted } = setup(`${row('x')}${fixed}${row('y')}`)
    const shape = () =>
      Array.from(root.children).map((child) => child.getAttribute('data-tallkit-sortable-item') ?? '-')

    key('ArrowUp', handle('y'), { altKey: true })
    expect(shape()).toEqual(['y', '-', 'x'])
    expect(announced()).toBe('Row y moved, 1 of 2')
    expect(sorted).toEqual([{ item: 'y', position: 0, order: ['y', 'x'] }])

    root.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }))
    root.append(root.querySelector('[data-fixed]'))
    data.sorted('x')
    await Promise.resolve()
    expect(shape()).toEqual(['y', '-', 'x'])
  })

  it('starts a named order from the rows, restores the old one and follows a form reset', async () => {
    document.body.innerHTML = `<form><div><input type="hidden" data-tallkit-sortable-field>${['a', 'b', 'c'].map(row).join('')}</div></form>`

    const root = document.querySelector('form > div')
    const data = Object.assign(sortableList({ texts, named: true, old: ['c', 'gone', 'a'] }), {
      $root: root,
      $el: root,
      $watch: vi.fn(),
      $nextTick: (callback) => queueMicrotask(callback)
    })

    data.init()
    await Promise.resolve()
    expect(data.order()).toEqual(['c', 'a', 'b'])
    expect(data.value).toEqual(['c', 'a', 'b'])

    const grip = root.querySelector('[data-tallkit-sortable-item="b"] button')
    grip.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowUp', altKey: true, bubbles: true }))
    expect(data.value).toEqual(['c', 'b', 'a'])

    root.closest('form').reset()
    vi.runAllTimers()
    expect(data.value).toEqual(['c', 'a', 'b'])
    expect(data.order()).toEqual(['c', 'a', 'b'])
  })

  it('keeps the keys of rows the page hides in their places of the model', () => {
    const { data, handle, key, sorted } = setup(['a', 'b', 'd'].map(row).join(''))

    data.value = ['a', 'b', 'c', 'd']
    key('ArrowDown', handle('b'), { altKey: true })

    expect(data.order()).toEqual(['a', 'd', 'b'])
    expect(data.value).toEqual(['a', 'd', 'c', 'b'])
    expect(sorted).toEqual([{ item: 'b', position: 2, order: ['a', 'd', 'c', 'b'] }])
  })

  it('puts a key the model lacks after the row before it', () => {
    const { data, handle, key } = setup(['a', 'n', 'b'].map(row).join(''))

    data.value = ['a', 'h', 'b']
    key('ArrowUp', handle('b'), { altKey: true })

    expect(data.value).toEqual(['a', 'h', 'b', 'n'])
  })

  it('keeps a new row after the row before it', () => {
    const { data, handle, key } = setup(['a', 'n', 'b', 'c'].map(row).join(''))

    data.value = ['a', 'h', 'b', 'c']
    key('ArrowUp', handle('c'), { altKey: true })

    expect(data.value).toEqual(['a', 'n', 'h', 'c', 'b'])
  })
  describe('while a Livewire update morphs the rows', () => {
    const hooks = {}

    beforeEach(() => {
      window.Livewire = { hook: (name, callback) => ((hooks[name] = callback), () => delete hooks[name]) }
    })

    afterEach(() => {
      delete window.Livewire
    })

    // As the morph does: every row back in the server's order, the focus lost on the way.
    const morph = (root, handle, order, focused) => {
      hooks.morph({ el: document.body })
      handle(focused).dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: null }))
      order.forEach((key) => root.append(root.querySelector(`[data-tallkit-sortable-item="${key}"]`)))
      handle(focused).setAttribute('aria-pressed', 'false')
      handle(focused).blur()
      hooks.morphed({ el: document.body })
      vi.runAllTimers()
    }

    it('keeps the grab and the move when the server order did not change', () => {
      const { root, data, handle, key, sorted } = setup()

      handle('a').focus()
      key(' ', handle('a'))
      key('ArrowDown', handle('a'))
      morph(root, handle, ['a', 'b', 'c'], 'a')

      expect(sorted).toEqual([])
      expect(data.order()).toEqual(['b', 'a', 'c'])
      expect(handle('a').getAttribute('aria-pressed')).toBe('true')
      expect(document.activeElement).toBe(handle('a'))

      key('ArrowDown', handle('a'))
      key(' ', handle('a'))
      expect(sorted).toEqual([{ item: 'a', position: 2, order: ['b', 'c', 'a'] }])
    })

    it('cancels the grab without sending anything when the server changed the order', () => {
      const { root, data, handle, key, sorted } = setup()

      handle('a').focus()
      key(' ', handle('a'))
      key('ArrowDown', handle('a'))
      morph(root, handle, ['c', 'b', 'a'], 'a')

      expect(sorted).toEqual([])
      expect(data.grabbed).toBeNull()
      expect(data.order()).toEqual(['c', 'b', 'a'])
      expect(handle('a').getAttribute('aria-pressed')).toBe('false')
      expect(announced()).toBe('Row a back, 3 of 3')
    })
  })

  it('never sends a key twice', () => {
    const { root, data } = setup(['a', 'b', 'c', 'd'].map(row).join(''))

    // What the rows read as midway through a morph that moves one.
    data.value = ['a', 'b', 'c', 'd']
    root.querySelector('[data-tallkit-sortable-item="d"]').remove()
    root.insertBefore(root.firstElementChild.cloneNode(true), root.lastElementChild)
    data.commit(root.firstElementChild)

    expect(data.value).toEqual(['a', 'b', 'c', 'd'])
  })
})
