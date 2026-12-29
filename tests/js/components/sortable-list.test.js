// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest'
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

function setup() {
  const root = html(`<div>${['a', 'b', 'c'].map(row).join('')}</div>`)
  const data = sortableList({ texts })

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
})
