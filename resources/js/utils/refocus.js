import { dataKey, dataSelector, storageKey } from './naming'
import { isRendered } from './focus'
import { browserStorage } from './storage'
import { onLivewireCommit, onLivewireMorphed, onLivewireNavigated } from './livewire'

// A control that removes itself leaves the focus on <body>: hand it to a neighbor once it is gone.
const STORE_KEY = storageKey('refocus')
// The intent lasts until the request it started answers; this only bounds one that never does.
const LIFETIME = 30000
const RELOAD_LIFETIME = 10000

let intent = null
let pressed = null
let moving = false
let installed = false

const usable = (el) =>
  !!el?.isConnected && !el.closest(`[hidden], [inert], ${dataSelector('dismissed')}`) && isRendered(el)

const toolbars = () => Array.from(document.querySelectorAll(dataSelector('table-toolbar')))

function filtersOf(toolbar) {
  return Array.from(toolbar?.querySelectorAll(dataSelector('refocus', 'filter')) ?? [])
}

function searchBox(name, scope) {
  const toolbar = document.querySelector(dataSelector('table-toolbar-search', name))
  const slots = Array.from(document.querySelectorAll(dataSelector('table-toolbar-search-slot')))

  // A search slot of the app's own has no known name: its first text box, in the table of the cleared search first.
  const slotBox = [...slots.filter((slot) => scope?.contains(slot)), ...slots]
    .map((slot) =>
      Array.from(slot.querySelectorAll('input[type=search], input[type=text], input:not([type])')).find(usable)
    )
    .find(Boolean)

  return [
    toolbar?.querySelector('input[type=search]'),
    name ? document.querySelector(`input[type=search][name="${CSS.escape(name)}"]`) : null,
    slotBox
  ].find(usable)
}

function sortControl(column, scope) {
  const controls = Array.from(document.querySelectorAll(dataSelector('refocus-sort', column)))

  return [...controls.filter((el) => scope?.contains(el)), ...controls].find(usable)
}

function target({ kind, toolbar: toolbarIndex, index, search, sort, removed, scope }) {
  if (kind === 'search') return searchBox(search, scope)
  if (kind === 'sort') return sortControl(sort, scope)

  const toolbar = toolbars()[toolbarIndex]
  const left = filtersOf(toolbar).filter((el) => el !== removed && !removed?.contains(el) && usable(el))

  return [
    left[index],
    left[index - 1],
    toolbar?.querySelector(dataSelector('table-toolbar-filters')),
    toolbar?.querySelector('input[type=search]')
  ].find(usable)
}

function focusLost() {
  const active = document.activeElement

  return !active || active === document.body || !usable(active) || !!intent.removed?.contains(active)
}

export function refocus() {
  if (!intent) return

  if (Date.now() > intent.until) {
    intent = null
    return
  }

  if (!focusLost()) return

  // The focus this moves isn't the user's: it keeps the intent for the morph still to come.
  moving = true

  try {
    target(intent)?.focus()
  } finally {
    moving = false
  }
}

// A request answered after the action: refocus once, then forget the intent, unless that answer still left the
// pressed control there (another request, sent first, answered first).
function settle(of, failed) {
  queueMicrotask(() => {
    if (intent !== of) return

    // A failed request morphed nothing.
    if (!failed) refocus()

    if (intent === of && (failed || of.kind === 'sort' || !of.removed || !usable(of.removed))) intent = null
  })
}

function bindCommit({ succeed, fail }) {
  const of = intent

  if (!of || of.href) return

  succeed?.(() => settle(of, false))
  fail?.(() => settle(of, true))
}

function forget(event) {
  if (intent && !moving && !event.target.closest?.(dataSelector('refocus'))) intent = null
}

function remember(event) {
  const el = event.target.closest?.(dataSelector('refocus'))

  if (event.type === 'pointerdown') {
    pressed = el
    return
  }

  if (event.type === 'pointerup') {
    const same = el && el === pressed

    pressed = null

    if (!same) return
  }

  if (event.type === 'keydown') {
    if (!['Enter', ' '].includes(event.key) || event.ctrlKey || event.metaKey || event.altKey) return

    // Space doesn't follow a link.
    if (event.key === ' ' && el?.matches('a[href]')) return
  }

  if (!el) return

  const kind = el.getAttribute(dataKey('refocus'))
  const toolbar = el.closest(dataSelector('table-toolbar'))
  const usableFilters = filtersOf(toolbar).filter(usable)

  intent = {
    kind,
    toolbar: toolbars().indexOf(toolbar),
    index: Math.max(usableFilters.indexOf(el), 0),
    search: el.getAttribute(dataKey('refocus-search')),
    sort: el.getAttribute(dataKey('refocus-sort')),
    removed: el.closest(dataSelector('badge')) ?? el,
    scope: el.closest(dataSelector('table-container')),
    until: Date.now() + LIFETIME
  }

  // A link loads another page: the intent waits in the session for it (wire:navigate keeps this script).
  const href = el.closest('a[href]')?.href

  if (href) {
    const { removed, until, scope, ...stored } = intent

    intent.href = href
    browserStorage('session').setText(STORE_KEY, JSON.stringify({ ...stored, href, at: Date.now() }))
  }
}

export function restoreRefocus() {
  const session = browserStorage('session')
  const text = session.getText(STORE_KEY)

  if (!text) return

  session.remove(STORE_KEY)

  try {
    const { href, at, ...stored } = JSON.parse(text)

    if (href !== window.location.href || Date.now() - at > RELOAD_LIFETIME) return

    intent = { ...stored, removed: null, scope: null, until: Date.now() + LIFETIME }
    refocus()

    // The new page is there: nothing else will come for this intent.
    intent = null
  } catch {}
}

export function installRefocus() {
  if (installed) return

  installed = true

  // wire:navigate follows the link on mouseup over the element it went down on, or on Enter, before any click.
  for (const type of ['pointerdown', 'pointerup', 'keydown', 'click']) document.addEventListener(type, remember, true)
  for (const type of ['pointerdown', 'focusin']) document.addEventListener(type, forget, true)

  onLivewireCommit(bindCommit)
  onLivewireMorphed(() => queueMicrotask(refocus))
  onLivewireNavigated(() => queueMicrotask(restoreRefocus))

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', restoreRefocus, { once: true })
  } else {
    restoreRefocus()
  }
}
