// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

const fragment = (html) => {
  const el = document.createElement('div')
  el.innerHTML = html

  return el
}

describe('morph registry', () => {
  let utils
  let hooks

  beforeEach(async () => {
    vi.resetModules()
    hooks = []
    window.Livewire = { hook: vi.fn((name, callback) => (hooks.push([name, callback]), () => {})) }
    utils = await import('../../../resources/js/utils/livewire')
  })

  afterEach(() => {
    delete window.Livewire
  })

  const morph = (el, toEl) => {
    for (const [name, callback] of hooks) if (name === 'morph.updating') callback({ el, toEl })
  }

  it('registers a single morph hook for every instance', () => {
    for (let i = 0; i < 5; i++) {
      const root = fragment('<input>')

      utils.keepAttributesOnMorph(root.firstChild, ['type'])
      utils.keepAttributesInside(root, () => true, ['style'])
      utils.onElementMorph(root, () => {})
    }

    expect(hooks.filter(([name]) => name === 'morph.updating')).toHaveLength(1)
  })

  it('keeps the attributes of the elements given, until stopped', () => {
    const from = fragment('<input type="text"><input type="text">')
    const stop = utils.keepAttributesOnMorph([from.firstChild], ['type'])
    const to = () => fragment('<input type="password">').firstChild

    const first = to()
    const second = to()

    morph(from.firstChild, first)
    morph(from.lastChild, second)
    expect(first.getAttribute('type')).toBe('text')
    expect(second.getAttribute('type')).toBe('password')

    stop()
    const again = to()
    morph(from.firstChild, again)
    expect(again.getAttribute('type')).toBe('password')
  })

  it('keeps the attributes of matching elements inside a root, added ones too', () => {
    const root = fragment('<ul><li data-x style="left: 1px"></li></ul>')
    const stop = utils.keepAttributesInside(root, (el) => el.hasAttribute('data-x'), ['style'])
    const added = document.createElement('li')

    added.setAttribute('data-x', '')
    added.setAttribute('style', 'left: 2px')
    root.firstChild.append(added)

    const to = [fragment('<li data-x></li>').firstChild, fragment('<li data-x></li>').firstChild]
    const outside = fragment('<li data-x style="left: 3px"></li>').firstChild
    const outsideTo = fragment('<li data-x></li>').firstChild

    morph(root.querySelector('li'), to[0])
    morph(added, to[1])
    morph(outside, outsideTo)
    expect(to.map((el) => el.getAttribute('style'))).toEqual(['left: 1px', 'left: 2px'])
    expect(outsideTo.hasAttribute('style')).toBe(false)

    stop()
    stop()
    const later = fragment('<li data-x></li>').firstChild
    morph(added, later)
    expect(later.hasAttribute('style')).toBe(false)
  })
})
