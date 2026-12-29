import { dataKey, dataSelector, storageKey } from './naming'
import { isRendered } from './focus'
import { browserStorage } from './storage'
import { onLivewireMorphed, onLivewireNavigated } from './livewire'

// A control that removes itself leaves the focus on <body>: hand it to a neighbor once it is gone.
const STORE_KEY = storageKey('refocus')
const LIFETIME = 3000
const RELOAD_LIFETIME = 10000

let intent = null
let installed = false

const usable = (el) =>
  !!el?.isConnected && !el.closest(`[hidden], [inert], ${dataSelector('dismissed')}`) && isRendered(el)

const toolbars = () => Array.from(document.querySelectorAll(dataSelector('table-toolbar')))

function filtersOf(toolbar) {
  return Array.from(toolbar?.querySelectorAll(dataSelector('refocus', 'filter')) ?? [])
}

function searchBox(name) {
  const toolbar = document.querySelector(dataSelector('table-toolbar-search', name))

  return (
    toolbar?.querySelector('input[type=search]') ??
    document.querySelector(`input[type=search][name="${CSS.escape(name)}"]`)
  )
}

function target({ kind, toolbar: toolbarIndex, index, search, removed }) {
  if (kind === 'search') return searchBox(search)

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

  if (focusLost()) target(intent)?.focus()
}

function remember(event) {
  if (
    event.type === 'keydown' &&
    (!['Enter', ' '].includes(event.key) || event.ctrlKey || event.metaKey || event.altKey)
  ) {
    return
  }

  const el = event.target.closest?.(dataSelector('refocus'))

  if (!el) return

  const kind = el.getAttribute(dataKey('refocus'))
  const toolbar = el.closest(dataSelector('table-toolbar'))
  const usableFilters = filtersOf(toolbar).filter(usable)

  intent = {
    kind,
    toolbar: toolbars().indexOf(toolbar),
    index: Math.max(usableFilters.indexOf(el), 0),
    search: el.getAttribute(dataKey('refocus-search')),
    removed: el.closest(dataSelector('badge')) ?? el,
    until: Date.now() + LIFETIME
  }

  // A link loads another page: the intent waits in the session for it (wire:navigate keeps this script).
  const href = el.closest('a[href]')?.href

  if (href) {
    const { removed, until, ...stored } = intent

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

    intent = { ...stored, removed: null, until: Date.now() + LIFETIME }
    refocus()
  } catch {}
}

export function installRefocus() {
  if (installed) return

  installed = true

  // wire:navigate acts on mousedown and Enter, before any click.
  for (const type of ['pointerdown', 'keydown', 'click']) document.addEventListener(type, remember, true)

  onLivewireMorphed(() => queueMicrotask(refocus))
  onLivewireNavigated(() => queueMicrotask(restoreRefocus))

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', restoreRefocus, { once: true })
  } else {
    restoreRefocus()
  }
}
