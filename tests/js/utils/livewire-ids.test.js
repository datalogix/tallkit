// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { keepIdsOnMorph } from '../../../resources/js/utils/livewire'

const fragment = (html) => {
  const el = document.createElement('div')
  el.innerHTML = html

  return el
}

describe('keepIdsOnMorph', () => {
  afterEach(() => {
    delete window.Livewire
  })

  const morph = (from, to, nodes) => {
    let handler
    window.Livewire = { hook: vi.fn((name, callback) => ((handler = callback), () => {})) }
    keepIdsOnMorph(() => nodes)
    handler({ el: from, toEl: to })
  }

  it('gives the incoming element the id the browser gave the current one', () => {
    const from = fragment('<span></span><button id="tallkit-popover-trigger-a"></button>')
    const to = fragment('<span></span><button></button>')

    morph(from, to, [from.querySelector('button')])

    expect(to.querySelector('button').id).toBe('tallkit-popover-trigger-a')
  })

  it('leaves an incoming id, another tag and other parents alone', () => {
    const from = fragment('<button id="a"></button><i id="b"></i>')
    const to = fragment('<button id="server"></button><b></b>')
    const elsewhere = fragment('<button id="c"></button>').firstChild

    morph(from, to, [...from.children, elsewhere, null])

    expect(to.firstChild.id).toBe('server')
    expect(to.lastChild.id).toBe('')
  })
})
