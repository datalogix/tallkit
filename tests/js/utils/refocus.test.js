// @vitest-environment happy-dom
import { beforeAll, beforeEach, describe, expect, it } from 'vitest'
import { installRefocus, refocus, restoreRefocus } from '../../../resources/js/utils/refocus'
import { dataKey, storageKey } from '../../../resources/js/utils/naming'

const morphed = []

beforeAll(() => {
  Element.prototype.getClientRects = function () {
    return this.closest('[hidden]') || !this.isConnected ? [] : [{}]
  }
  window.Livewire = { hook: (name, handler) => name === 'morphed' && morphed.push(handler) }
  installRefocus()
})

beforeEach(() => sessionStorage.clear())

const morph = async () => {
  morphed.forEach((hook) => hook({}))
  await Promise.resolve()
}

const toolbar = (filters, { search = true, filtersButton = false } = {}) => `
  <div ${dataKey('table-toolbar')} ${search ? `${dataKey('table-toolbar-search')}="search"` : ''}>
    ${search ? '<input type="search" id="search">' : ''}
    ${filtersButton ? `<button id="filters" ${dataKey('table-toolbar-filters')}>Filters</button>` : ''}
    ${filters.map((f) => `<span id="badge-${f}"><button id="close-${f}" ${dataKey('refocus')}="filter">x</button></span>`).join('')}
  </div>`

const remove = (id) => document.getElementById(id).remove()

describe('refocus after removing an active filter', () => {
  it('moves to the next badge once Livewire removed the closed one', async () => {
    document.body.innerHTML = toolbar(['a', 'b', 'c'])
    document.getElementById('close-b').focus()
    document.getElementById('close-b').click()
    remove('badge-b')

    await morph()

    expect(document.activeElement.id).toBe('close-c')
  })

  it('moves to the previous badge when the last one closed', async () => {
    document.body.innerHTML = toolbar(['a', 'b'])
    document.getElementById('close-b').focus()
    document.getElementById('close-b').click()
    document.getElementById('badge-b').hidden = true

    refocus()

    expect(document.activeElement.id).toBe('close-a')
  })

  it('moves to the filters button, else the search box, when no badge is left', async () => {
    document.body.innerHTML = toolbar(['a'], { filtersButton: true })
    document.getElementById('close-a').click()
    remove('badge-a')
    await morph()
    expect(document.activeElement.id).toBe('filters')

    document.body.innerHTML = toolbar(['a'])
    document.getElementById('close-a').click()
    remove('badge-a')
    await morph()
    expect(document.activeElement.id).toBe('search')
  })

  it('leaves alone a focus the user already moved', async () => {
    document.body.innerHTML = toolbar(['a', 'b']) + '<input id="other">'
    document.getElementById('close-a').click()
    document.getElementById('other').focus()
    remove('badge-a')

    await morph()

    expect(document.activeElement.id).toBe('other')
  })

  it('keeps the intent across a full page load for a link', () => {
    document.body.innerHTML = toolbar(['a'])
      .replace('<button id="close-a"', `<a href="${location.href}" id="close-a"`)
      .replace('x</button>', 'x</a>')
    document.getElementById('close-a').addEventListener('click', (event) => event.preventDefault())
    document.getElementById('close-a').click()

    expect(JSON.parse(sessionStorage.getItem(storageKey('refocus')))).toMatchObject({ kind: 'filter', index: 0 })
  })
})

describe('restoreRefocus', () => {
  it('focuses the badge that took the removed one place after the reload', () => {
    document.body.innerHTML = toolbar(['a', 'c'])
    sessionStorage.setItem(
      storageKey('refocus'),
      JSON.stringify({ kind: 'filter', toolbar: 0, index: 1, href: location.href, at: Date.now() })
    )

    restoreRefocus()

    expect(document.activeElement.id).toBe('close-c')
    expect(sessionStorage.getItem(storageKey('refocus'))).toBeNull()
  })

  it('ignores an intent for another page', () => {
    document.body.innerHTML = toolbar(['a'])
    document.body.focus()
    sessionStorage.setItem(
      storageKey('refocus'),
      JSON.stringify({ kind: 'filter', toolbar: 0, index: 0, href: 'https://example.com/other', at: Date.now() })
    )

    restoreRefocus()

    expect(document.activeElement.id).not.toBe('close-a')
  })
})

describe('refocus after clearing the search', () => {
  it('moves to the toolbar search box of that name', async () => {
    document.body.innerHTML =
      toolbar([]) +
      `<div id="empty"><button id="clear" ${dataKey('refocus')}="search" ${dataKey('refocus-search')}="search">Clear</button></div>`
    document.getElementById('clear').focus()
    document.getElementById('clear').click()
    remove('empty')

    await morph()

    expect(document.activeElement.id).toBe('search')
  })
})

describe('refocus intent', () => {
  it('is taken on Enter, before wire:navigate prevents the click', async () => {
    document.body.innerHTML = toolbar(['a', 'b'])
    document.getElementById('close-a').dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }))
    remove('badge-a')

    await morph()

    expect(document.activeElement.id).toBe('close-b')
  })

  it('is restored after wire:navigate', async () => {
    document.body.innerHTML = toolbar(['a', 'b'])
      .replace('<button id="close-a"', `<a href="${location.href}" id="close-a"`)
      .replace('x</button>', 'x</a>')
    document.getElementById('close-a').dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }))
    document.body.innerHTML = toolbar(['b'])

    document.dispatchEvent(new Event('livewire:navigated'))
    await Promise.resolve()

    expect(document.activeElement.id).toBe('close-b')
  })
})
