// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

const fragment = (html) => {
  const el = document.createElement('div')
  el.innerHTML = html

  return el
}

describe('keepIdsOnMorph', () => {
  let keepIdsOnMorph
  let hooks

  beforeEach(async () => {
    vi.resetModules()
    hooks = []
    window.Livewire = { hook: vi.fn((name, callback) => (hooks.push([name, callback]), () => {})) }
    ;({ keepIdsOnMorph } = await import('../../../resources/js/utils/livewire'))
  })

  afterEach(() => {
    delete window.Livewire
  })

  const morph = (el, toEl) => {
    for (const [name, callback] of hooks) if (name === 'morph.updating') callback({ el, toEl })
  }

  it('gives the incoming trigger and panel the ids the browser gave the current ones', () => {
    const from = fragment('<button id="trigger"></button><div popover id="panel"></div>')
    const to = fragment('<button></button><div popover></div>')

    keepIdsOnMorph(from, () => [
      [from.firstChild, 'first'],
      [from.lastChild, 'last']
    ])
    morph(from, to)

    expect(to.firstChild.id).toBe('trigger')
    expect(to.lastChild.id).toBe('panel')
  })

  it('registers a single morph hook for every root', () => {
    for (let i = 0; i < 5; i++) keepIdsOnMorph(fragment(''), () => [])

    expect(hooks.filter(([name]) => name === 'morph.updating')).toHaveLength(1)
  })

  it('finds the panel as the last child when content shows up between trigger and panel', () => {
    const from = fragment('<button id="trigger"></button><div popover id="panel"></div>')
    const to = fragment('<button></button><div class="extra"></div><div popover></div>')

    keepIdsOnMorph(from, () => [
      [from.firstChild, 'first'],
      [from.lastChild, 'last']
    ])
    morph(from, to)

    expect(to.querySelector('.extra').id).toBe('')
    expect(to.lastChild.id).toBe('panel')
    expect(to.querySelectorAll('#panel')).toHaveLength(1)
  })

  it('copies a nested trigger id only when the children counts match', () => {
    const from = fragment('<div><span></span><input id="control"></div><div popover id="panel"></div>')
    const same = fragment('<div><span></span><input></div><div popover></div>')
    const changed = fragment('<div><span></span><b></b><input></div><div popover></div>')
    const control = from.querySelector('input')

    keepIdsOnMorph(from, () => [[control, 'first']])
    morph(from, same)
    morph(from, changed)

    expect(same.querySelector('input').id).toBe('control')
    expect(changed.querySelector('input').id).toBe('')
  })

  it('never copies an id the incoming tree already has', () => {
    const from = fragment('<button id="trigger"></button><div popover id="panel"></div>')
    const to = fragment('<button></button><p id="panel"></p><div popover></div>')

    keepIdsOnMorph(from, () => [[from.lastChild, 'last']])
    morph(from, to)

    expect(to.lastChild.id).toBe('')
  })

  it('leaves an incoming id, another tag, a panel without popover and unregistered roots alone', () => {
    const from = fragment('<button id="a"></button><i id="b" popover></i>')
    const to = fragment('<button id="server"></button><b popover></b>')
    const plain = fragment('<button></button><i></i>')
    const other = fragment('<button id="c"></button>')
    const otherTo = fragment('<button></button>')

    const stop = keepIdsOnMorph(from, () => [
      [from.firstChild, 'first'],
      [from.lastChild, 'last'],
      [other.firstChild, null],
      [null, null]
    ])
    morph(from, to)
    morph(from, plain)
    morph(other, otherTo)

    expect(to.firstChild.id).toBe('server')
    expect(to.lastChild.id).toBe('')
    expect(plain.lastChild.id).toBe('')
    expect(otherTo.firstChild.id).toBe('')

    const later = fragment('<button></button><i popover></i>')

    stop()
    morph(from, later)

    expect(later.firstChild.id).toBe('')
  })
})
