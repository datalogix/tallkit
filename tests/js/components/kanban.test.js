// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { kanban } from '../../../resources/js/components/kanban'
import { fakeAlpine, html, mount } from '../alpine'

const texts = {
  grabbed: ':name grabbed in :column, :position of :total',
  moved: ':name moved to :column, :position of :total',
  dropped: ':name dropped in :column, :position of :total',
  cancelled: ':name back in :column, :position of :total'
}

const BLOCK = '<!--[if BLOCK]><![endif]-->'
const END = '<!--[if ENDBLOCK]><![endif]-->'

const card = (key, tag = 'div') =>
  `<${tag} data-tallkit-kanban-card data-tallkit-kanban-key="${key}" tabindex="0" id="card-${key}">Card ${key}</${tag}>`
// As Livewire renders a column's @foreach: markers around the loop, and around a card under an @if.
const column = (key, cards, { wrap = false } = {}) =>
  `<section data-tallkit-kanban-column><header><h3 data-tallkit-heading>Col ${key}</h3></header><div data-tallkit-kanban-cards data-tallkit-kanban-key="${key}">${BLOCK}${cards
    .map((c) => (wrap ? `${BLOCK}${card(c)}${END}` : card(c)))
    .join('\n')}${END}</div></section>`

function setup(markup = column('a', ['1', '2', '3']) + column('b', ['4']) + column('c', [])) {
  const root = html(`<div data-tallkit-kanban>${markup}</div>`)
  const data = mount(kanban({ texts }), root)
  const el = (key) => root.querySelector(`#card-${key}`)
  // Each press flushes the live region, as a user's pauses between keys do.
  const key = (k, target, extra = {}) => {
    const event = new KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true, ...extra })

    target.dispatchEvent(event)
    vi.runAllTimers()

    return event
  }
  const moved = []
  root.addEventListener('moved', (event) => moved.push(event.detail))
  const board = () =>
    [...root.querySelectorAll('[data-tallkit-kanban-cards]')]
      .map((list) => [...list.children].map((child) => child.getAttribute('data-tallkit-kanban-key')).join(','))
      .join(' | ')

  return { root, data, el, key, moved, board }
}

const announced = () => document.querySelector('[data-tallkit-announcer]')?.textContent

describe('kanban keyboard', () => {
  beforeEach(() => {
    fakeAlpine()
    vi.useFakeTimers()
    vi.runAllTimers()
  })

  it('grabs, moves within and across columns and drops a card', () => {
    const { el, key, moved, board } = setup()

    el('1').focus()
    key(' ', el('1'))
    expect(el('1').hasAttribute('data-tallkit-kanban-grabbed')).toBe(true)
    expect(announced()).toBe('Card 1 grabbed in Col a, 1 of 3')

    key('ArrowDown', el('1'))
    expect(board()).toBe('2,1,3 | 4 | ')
    expect(announced()).toBe('Card 1 moved to Col a, 2 of 3')

    key('ArrowRight', el('1'))
    expect(board()).toBe('2,3 | 4,1 | ')
    expect(announced()).toBe('Card 1 moved to Col b, 2 of 2')
    expect(document.activeElement).toBe(el('1'))
    expect(moved).toEqual([])

    key(' ', el('1'))
    expect(el('1').hasAttribute('data-tallkit-kanban-grabbed')).toBe(false)
    expect(announced()).toBe('Card 1 dropped in Col b, 2 of 2')
    expect(moved).toEqual([{ card: '1', column: 'b', position: 1 }])
  })

  it('drops into an empty column between its loop markers', () => {
    const { root, el, key, moved } = setup()

    key('ArrowRight', el('2'), { altKey: true })
    key('ArrowRight', el('2'), { altKey: true })

    const list = root.querySelectorAll('[data-tallkit-kanban-cards]')[2]
    expect(
      [...list.childNodes].map((node) => (node.nodeType === Node.COMMENT_NODE ? node.textContent : node.id))
    ).toEqual(['[if BLOCK]><![endif]', 'card-2', '[if ENDBLOCK]><![endif]'])
    expect(moved).toEqual([
      { card: '2', column: 'b', position: 1 },
      { card: '2', column: 'c', position: 0 }
    ])
  })

  it('moves a card with the markers of the @if around it', () => {
    const { root, el, key } = setup(column('a', ['1', '2'], { wrap: true }))

    key('ArrowDown', el('1'), { altKey: true })

    const shape = [...root.querySelector('[data-tallkit-kanban-cards]').childNodes]
      .filter((node) => node.nodeType !== Node.TEXT_NODE)
      .map((node) => (node.nodeType === Node.COMMENT_NODE ? (node.textContent.includes('END') ? ')' : '(') : node.id))
      .join('')
    expect(shape).toBe('((card-2)(card-1))')
  })

  it('puts the card back on escape without an event', () => {
    const { el, key, moved, board } = setup()

    key(' ', el('2'))
    key('ArrowLeft', el('2'))
    key('ArrowRight', el('2'))
    key('ArrowUp', el('2'))
    expect(board()).toBe('1,3 | 2,4 | ')

    const escape = key('Escape', el('2'))
    expect(escape.defaultPrevented).toBe(true)
    expect(board()).toBe('1,2,3 | 4 | ')
    expect(announced()).toBe('Card 2 back in Col a, 2 of 3')
    expect(moved).toEqual([])
  })

  it('drops without an event when the card did not move', () => {
    const { el, key, moved } = setup()

    key('Enter', el('2'))
    key('ArrowUp', el('2'))
    key('ArrowDown', el('2'))
    key('Enter', el('2'))

    expect(moved).toEqual([])
  })

  it('moves to the top and bottom with Home and End', () => {
    const { el, key, moved, board } = setup()

    key('End', el('1'), { altKey: true })
    expect(board()).toBe('2,3,1 | 4 | ')
    key('Home', el('1'), { altKey: true })
    expect(board()).toBe('1,2,3 | 4 | ')
    expect(moved.map((detail) => detail.position)).toEqual([2, 0])
  })

  it('stops at the edges of the board', () => {
    const { el, key, moved, board } = setup()

    key('ArrowLeft', el('1'), { altKey: true })
    key('ArrowUp', el('1'), { altKey: true })
    key('ArrowDown', el('3'), { altKey: true })

    expect(board()).toBe('1,2,3 | 4 | ')
    expect(moved).toEqual([])
  })

  it('mirrors the left and right arrows in a right-to-left page', () => {
    const { root, el, key, board } = setup()

    root.setAttribute('dir', 'rtl')

    key('ArrowLeft', el('1'), { altKey: true })

    expect(board()).toBe('2,3 | 1,4 | ')
  })

  it('ignores the arrows on a card not grabbed and the keys of controls inside a card', () => {
    const { root, el, key, board } = setup()

    el('1').insertAdjacentHTML('beforeend', '<button id="inner">Edit</button>')
    key('ArrowDown', el('1'))
    const space = key(' ', root.querySelector('#inner'))

    expect(board()).toBe('1,2,3 | 4 | ')
    expect(space.defaultPrevented).toBe(false)
    expect(el('1').hasAttribute('data-tallkit-kanban-grabbed')).toBe(false)
  })

  it('leaves Enter to a button card and takes Space from its click', () => {
    const { root, el, key } = setup(column('a', ['1']).replace(card('1'), card('1', 'button')))

    expect(key('Enter', el('1')).defaultPrevented).toBe(false)
    expect(key(' ', el('1')).defaultPrevented).toBe(true)

    const keyup = new KeyboardEvent('keyup', { key: ' ', bubbles: true, cancelable: true })
    el('1').dispatchEvent(keyup)
    expect(keyup.defaultPrevented).toBe(true)
    expect(root.querySelector('[data-tallkit-kanban-grabbed]')).toBe(el('1'))
  })

  it('leaves cards without a key and cards of a nested board alone', () => {
    const { root, key } = setup(
      `${column('a', ['1'])}<div data-tallkit-kanban>${column('z', ['9'])}</div>`.replace(
        '</div></section>',
        '<div data-tallkit-kanban-card id="card-x">No key</div></div></section>'
      )
    )

    expect(key(' ', root.querySelector('#card-x')).defaultPrevented).toBe(false)
    expect(key(' ', root.querySelector('#card-9')).defaultPrevented).toBe(false)
  })

  it('drops the grabbed card when the focus leaves it', () => {
    const { el, key, moved } = setup()

    el('1').focus()
    key(' ', el('1'))
    key('ArrowDown', el('1'))
    el('4').focus()

    expect(moved).toEqual([{ card: '1', column: 'a', position: 1 }])
    expect(el('1').hasAttribute('data-tallkit-kanban-grabbed')).toBe(false)
  })

  it('gives the focus back to the card after a Livewire morph took it', () => {
    const hooks = {}
    window.Livewire = {
      hook: vi.fn((name, handler) => {
        hooks[name] = handler

        return vi.fn()
      })
    }

    const { root, data, el } = setup()

    el('2').focus()
    hooks.morph({ el: root })
    el('2').blur()
    hooks.morphed({ el: root })
    expect(document.activeElement).toBe(el('2'))

    data.destroy()
    delete window.Livewire
  })
  describe('while a Livewire update morphs the board', () => {
    const hooks = {}

    beforeEach(() => {
      window.Livewire = { hook: (name, callback) => ((hooks[name] = callback), () => delete hooks[name]) }
    })

    afterEach(() => {
      delete window.Livewire
    })

    // As the morph does: the cards back where the server has them, the grabbed mark gone and the focus lost.
    const morph = (root, el, columns, focused) => {
      hooks.morph({ el: root })
      el(focused).dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: null }))
      for (const [key, cards] of Object.entries(columns)) {
        const list = root.querySelector(`[data-tallkit-kanban-cards][data-tallkit-kanban-key="${key}"]`)
        cards.forEach((c) => list.insertBefore(el(c), list.lastChild))
      }
      el(focused).removeAttribute('data-tallkit-kanban-grabbed')
      el(focused).blur()
      hooks.morphed({ el: root })
      vi.runAllTimers()
    }

    it('keeps the grab and the move when the server board did not change', () => {
      const { root, el, key, moved, board } = setup()

      el('1').focus()
      key(' ', el('1'))
      key('ArrowRight', el('1'))
      morph(root, el, { a: ['1', '2', '3'], b: ['4'] }, '1')

      expect(moved).toEqual([])
      expect(board()).toBe('2,3 | 1,4 | ')
      expect(el('1').hasAttribute('data-tallkit-kanban-grabbed')).toBe(true)
      expect(document.activeElement).toBe(el('1'))

      key('Escape', el('1'))
      expect(board()).toBe('1,2,3 | 4 | ')
      expect(moved).toEqual([])
    })

    it('cancels the grab without an event when the server changed the board', () => {
      const { root, data, el, key, moved, board } = setup()

      el('1').focus()
      key(' ', el('1'))
      key('ArrowRight', el('1'))
      morph(root, el, { a: ['2', '3'], b: ['4', '1'] }, '1')

      expect(moved).toEqual([])
      expect(data.grabbed).toBeNull()
      expect(board()).toBe('2,3 | 4,1 | ')
      expect(announced()).toBe('Card 1 back in Col b, 2 of 2')
    })
  })
})
