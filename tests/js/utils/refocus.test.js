// @vitest-environment happy-dom
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { installRefocus, refocus, restoreRefocus } from '../../../resources/js/utils/refocus'
import { dataKey, storageKey } from '../../../resources/js/utils/naming'

const morphed = []
const commits = []

beforeAll(() => {
  Element.prototype.getClientRects = function () {
    return this.closest('[hidden]') || !this.isConnected ? [] : [{}]
  }
  window.Livewire = {
    hook: (name, handler) => (name === 'morphed' ? morphed : name === 'commit' ? commits : []).push(handler)
  }
  installRefocus()
})

beforeEach(() => {
  sessionStorage.clear()
  // A press elsewhere forgets what an earlier test left.
  document.body.dispatchEvent(new MouseEvent('pointerdown', { bubbles: true }))
})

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

// A Livewire request: its commit starts now, and answer() morphs, then calls the succeed (or fail) callbacks.
const request = () => {
  const done = { succeed: [], fail: [] }

  commits.forEach((hook) => hook({ succeed: (cb) => done.succeed.push(cb), fail: (cb) => done.fail.push(cb) }))

  return {
    async answer(failed = false) {
      if (!failed) await morph()
      done[failed ? 'fail' : 'succeed'].forEach((cb) => cb())
      await Promise.resolve()
    }
  }
}

const pointer = (type, id) =>
  (id ? document.getElementById(id) : document.body).dispatchEvent(new MouseEvent(type, { bubbles: true }))

describe('refocus intent lifetime', () => {
  afterEach(() => vi.useRealTimers())

  it('lasts until the request the action started answers, however slow', async () => {
    vi.useFakeTimers({ toFake: ['Date'] })
    document.body.innerHTML = toolbar(['a', 'b'])
    document.getElementById('close-a').click()
    const slow = request()

    vi.advanceTimersByTime(3500)
    remove('badge-a')
    await slow.answer()

    expect(document.activeElement.id).toBe('close-b')
  })

  it('outlives an early refocus, for the morph that replaces the element it focused', async () => {
    document.body.innerHTML = toolbar(['a', 'b'], { filtersButton: true })
    document.getElementById('close-a').click()
    const slow = request()
    document.getElementById('badge-a').hidden = true
    refocus()
    expect(document.activeElement.id).toBe('close-b')

    document.body.innerHTML = toolbar(['b'], { filtersButton: true })
    await slow.answer()

    expect(document.activeElement.id).toBe('close-b')
  })

  it('is forgotten once the request answered, so a later morph moves nothing', async () => {
    document.body.innerHTML = toolbar(['a', 'b'], { filtersButton: true })
    document.getElementById('close-a').click()
    const first = request()
    remove('badge-a')
    await first.answer()
    expect(document.activeElement.id).toBe('close-b')

    document.activeElement.blur()
    remove('badge-b')
    await morph()

    expect(document.activeElement.id).not.toBe('filters')
  })

  it('is forgotten when a request fails', async () => {
    document.body.innerHTML = toolbar(['a', 'b'])
    document.getElementById('close-a').click()
    await request().answer(true)

    remove('badge-a')
    await morph()

    expect(document.activeElement.id).not.toBe('close-b')
  })

  it('waits for the next request when the one that answered left the pressed control there', async () => {
    document.body.innerHTML = toolbar(['a', 'b'])
    document.getElementById('close-a').click()
    await request().answer()

    const second = request()
    remove('badge-a')
    await second.answer()

    expect(document.activeElement.id).toBe('close-b')
  })

  it('is forgotten on a press or a focus somewhere else', async () => {
    document.body.innerHTML = toolbar(['a', 'b']) + '<input id="other">'
    document.getElementById('close-a').click()
    pointer('pointerdown')
    remove('badge-a')
    await morph()
    expect(document.activeElement.id).not.toBe('close-b')

    document.body.innerHTML = toolbar(['a', 'b']) + '<input id="other">'
    document.getElementById('close-a').click()
    document.getElementById('other').focus()
    document.getElementById('other').blur()
    remove('badge-a')
    await morph()
    expect(document.activeElement.id).not.toBe('close-b')
  })
})

describe('refocus intent taking', () => {
  it('needs the pointer released on the control it went down on', async () => {
    document.body.innerHTML = toolbar(['a', 'b']) + '<p id="off">off</p>'
    pointer('pointerdown', 'close-a')
    pointer('pointerup', 'off')
    remove('badge-a')
    await morph()
    expect(document.activeElement.id).not.toBe('close-b')

    document.body.innerHTML = toolbar(['a', 'b'])
    pointer('pointerdown', 'close-a')
    pointer('pointerup', 'close-a')
    remove('badge-a')
    await morph()
    expect(document.activeElement.id).toBe('close-b')
  })

  it('ignores Space on a link, which follows nothing', async () => {
    document.body.innerHTML = toolbar(['a', 'b'])
      .replace('<button id="close-a"', `<a href="${location.href}" id="close-a"`)
      .replace('x</button>', 'x</a>')
    document.getElementById('close-a').dispatchEvent(new KeyboardEvent('keydown', { key: ' ', bubbles: true }))
    remove('badge-a')
    await morph()

    expect(document.activeElement.id).not.toBe('close-b')
    expect(sessionStorage.getItem(storageKey('refocus'))).toBeNull()
  })

  it('clears the search into the first text box of a search slot of the app', async () => {
    document.body.innerHTML = `
      <div ${dataKey('table-container')}>
        <div ${dataKey('table-toolbar')}><div ${dataKey('table-toolbar-search-slot')}><input id="q" type="text"></div></div>
        <div id="empty"><button id="clear" ${dataKey('refocus')}="search" ${dataKey('refocus-search')}="search">Clear</button></div>
      </div>`
    document.getElementById('clear').click()
    remove('empty')
    await morph()

    expect(document.activeElement.id).toBe('q')
  })
})

describe('refocus after Clear filters', () => {
  it('moves to the Filters button, else the search box', async () => {
    const clearButton = `<button id="clear-all" ${dataKey('refocus')}="clear">Clear</button>`

    document.body.innerHTML = toolbar([], { filtersButton: true }).replace('</div>', `${clearButton}</div>`)
    document.getElementById('clear-all').click()
    remove('clear-all')
    await morph()
    expect(document.activeElement.id).toBe('filters')

    document.body.innerHTML = toolbar([]).replace('</div>', `${clearButton}</div>`)
    document.getElementById('clear-all').click()
    remove('clear-all')
    await morph()
    expect(document.activeElement.id).toBe('search')
  })
})

describe('refocus after sorting a table', () => {
  const header = (tag, column) =>
    `<th><${tag} ${tag === 'a' ? `href="${location.href}"` : ''} id="sort-${column}" ${dataKey('refocus')}="sort" ${dataKey('refocus-sort')}="${column}">${column}</${tag}></th>`

  it('focuses the header sorted again after wire:navigate', async () => {
    document.body.innerHTML = `<table>${header('a', 'name')}${header('a', 'email')}</table>`
    document.getElementById('sort-email').dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }))
    document.body.innerHTML = `<table>${header('a', 'name')}${header('a', 'email')}</table>`

    document.dispatchEvent(new Event('livewire:navigated'))
    await Promise.resolve()

    expect(document.activeElement.id).toBe('sort-email')
  })

  it('gives the focus back to the header a Livewire sort replaced, once', async () => {
    document.body.innerHTML = `<table>${header('button', 'name')}</table>`
    document.getElementById('sort-name').click()
    const sorting = request()
    document.body.innerHTML = `<table>${header('button', 'name')}</table>`
    await sorting.answer()

    expect(document.activeElement.id).toBe('sort-name')

    document.activeElement.blur()
    await morph()

    expect(document.activeElement.id).not.toBe('sort-name')
  })
})
