import { isCurrentHref } from './link'
import { dataKey, dataSelector } from './naming'

export function hasLivewire() {
  return !!window.Livewire
}

export function onLivewireHook(name, handler) {
  const off = window.Livewire?.hook(name, handler)

  return typeof off === 'function' ? off : () => {}
}

export const onLivewireCommit = (handler) => onLivewireHook('commit', handler)
export const onLivewireMorphed = (handler) => onLivewireHook('morphed', handler)
export const onLivewireMorphUpdating = (handler) => onLivewireHook('morph.updating', handler)

function onDocument(type, callback) {
  document.addEventListener(type, callback)

  return () => document.removeEventListener(type, callback)
}

export const onLivewireNavigating = (callback) => onDocument('livewire:navigating', callback)
export const onLivewireNavigated = (callback) => onDocument('livewire:navigated', callback)

// One morph.updating hook for the page, reading a registry: a hook per instance would run for every updated element of
// the page, so hundreds of instances made every update quadratic.
const elementMorphs = new WeakMap()
const subtreeMorphs = new WeakMap()
let subtrees = 0
let runningMorphs = false

function runMorphs(args) {
  if (!args.toEl || !args.el?.getAttribute) return

  elementMorphs.get(args.el)?.forEach((callback) => callback(args))

  if (!subtrees) return

  for (let node = args.el; node; node = node.parentElement)
    subtreeMorphs.get(node)?.forEach((callback) => callback(args))
}

function registerMorph(registry, key, callback) {
  if (!runningMorphs && window.Livewire) {
    runningMorphs = true
    onLivewireMorphUpdating(runMorphs)
  }

  let callbacks = registry.get(key)

  if (!callbacks) registry.set(key, (callbacks = new Set()))
  callbacks.add(callback)

  return () => {
    callbacks.delete(callback)
    if (!callbacks.size && registry.get(key) === callbacks) registry.delete(key)
  }
}

// Runs callback({ el, toEl, skip, ... }) when the morph updates this element.
export const onElementMorph = (el, callback) => registerMorph(elementMorphs, el, callback)

// Runs callback({ el, toEl, skip, ... }) when the morph updates root or any element inside it.
export function onSubtreeMorph(root, callback) {
  const stop = registerMorph(subtreeMorphs, root, callback)
  let stopped = false

  subtrees++

  return () => {
    if (stopped) return

    stopped = true
    subtrees--
    stop()
  }
}

function keepAttributes(names) {
  return ({ el, toEl }) => {
    if (!toEl.setAttribute) return

    for (const name of typeof names === 'function' ? names(el, toEl) : names) {
      const value = el.getAttribute(name)
      if (value !== null) toEl.setAttribute(name, value)
    }
  }
}

// names: a list, or (el, toEl) => list.
export function keepAttributesOnMorph(elements, names) {
  const keep = keepAttributes(names)
  const stops = [elements]
    .flat()
    .filter(Boolean)
    .map((el) => onElementMorph(el, keep))

  return () => stops.forEach((stop) => stop())
}

export function keepAttributesInside(root, match, names) {
  const keep = keepAttributes(names)

  return onSubtreeMorph(root, (args) => {
    if (match(args.el)) keep(args)
  })
}

// Livewire's morph pairs siblings by id: an element given an id in the browser, which the server's HTML lacks, would be
// replaced on every update (losing focus and listeners). The root hands the ids to the incoming tree before its
// children are morphed. One hook for every root: a hook per root would run for each updated element of the page.
const idKeepers = new WeakMap()
let keepingIds = false

function incomingPath(root, node) {
  const path = []

  for (let el = node; el !== root; el = el.parentElement) {
    if (!el?.parentElement) return null

    path.unshift(el)
  }

  return path
}

function incomingNode(root, toRoot, node, edge) {
  const path = incomingPath(root, node)

  if (!path) return null

  let to = toRoot

  for (const [depth, el] of path.entries()) {
    const parent = el.parentElement

    if (depth === 0 && edge === 'last') {
      to = to.lastElementChild
    } else if (depth === 0 && edge === 'first') {
      to = to.firstElementChild
    } else {
      if (to.children.length !== parent.children.length) return null

      to = to.children[Array.prototype.indexOf.call(parent.children, el)]
    }

    if (!to || to.tagName !== el.tagName) return null
    if (depth === 0 && edge === 'last' && !to.hasAttribute('popover')) return null
  }

  return to
}

function keepIds({ el, toEl }) {
  const nodes = idKeepers.get(el)

  if (!nodes || !toEl?.children) return

  for (const [node, edge] of nodes()) {
    if (!node?.id || !el.contains(node)) continue

    const incoming = node === el ? toEl : incomingNode(el, toEl, node, edge)

    if (!incoming || incoming.id || toEl.querySelector(`#${CSS.escape(node.id)}`)) continue

    incoming.id = node.id
  }
}

// nodes() gives [element, 'first' | 'last' | null] pairs: how the root's child holding the element is found again.
export function keepIdsOnMorph(root, nodes) {
  if (!keepingIds && window.Livewire) {
    keepingIds = true
    onLivewireMorphUpdating(keepIds)
  }

  idKeepers.set(root, nodes)

  return () => {
    if (idKeepers.get(root) === nodes) idKeepers.delete(root)
  }
}

let syncingCurrentLinks = false

export function installCurrentLinkSync() {
  if (syncingCurrentLinks) return

  syncingCurrentLinks = true

  // Livewire also fires livewire:navigated on the first load, where the server already set the current links.
  let navigating = false

  onLivewireNavigating(() => (navigating = true))

  // A persisted link isn't rendered again: its current state follows the new URL by the rule the server used.
  onLivewireNavigated(() => {
    if (!navigating) return

    for (const link of document.querySelectorAll(`[x-persist] a[href]${dataSelector('current')}`)) {
      const match = link.getAttribute(dataKey('current')).split(' ')

      if (isCurrentHref(link.getAttribute('href'), match.includes('exact'), !match.includes('path'))) {
        link.setAttribute('data-current', '')
        link.setAttribute('aria-current', 'page')
      } else {
        link.removeAttribute('data-current')
        link.removeAttribute('aria-current')
      }
    }
  })
}

let syncingIgnoredFields = false

export function installIgnoredFieldSync() {
  if (syncingIgnoredFields || !window.Livewire) return

  syncingIgnoredFields = true

  const attributes = [
    'aria-invalid',
    'data-invalid',
    'aria-describedby',
    'disabled',
    'readonly',
    'aria-readonly',
    'aria-required',
    dataKey('required-message')
  ]

  onLivewireMorphUpdating(({ el, toEl }) => {
    if (!toEl?.querySelectorAll) return

    // A control ignored on itself (wire:ignore.self) only keeps its own attributes: Livewire morphs its children.
    const self = !el?.hasAttribute?.('wire:ignore')

    if (self && !(el?.hasAttribute?.('wire:ignore.self') && el.hasAttribute(dataKey('control')))) return

    const pairs = [[el, toEl]]

    for (const to of self ? [] : toEl.querySelectorAll('[id]')) {
      const from = el.querySelector(`#${CSS.escape(to.id)}`)
      if (from) pairs.push([from, to])
    }

    for (const [from, to] of pairs) {
      for (const name of attributes) {
        let value = to.getAttribute(name)

        // A mark set in the browser stays (see markInvalid in field.js); the server's own error is noted under it.
        if (from._tallkitMarks?.keys.size && (name === 'aria-invalid' || name === 'data-invalid')) {
          if (name === 'aria-invalid') from._tallkitMarks.server = value === 'true'
          continue
        }

        if (name === 'aria-describedby') {
          const tips = (from.getAttribute(name) ?? '')
            .split(' ')
            .filter((id) => id && document.getElementById(id)?.closest(dataSelector('tooltip-descriptions')))

          if (tips.length) value = [...new Set([...(value ?? '').split(' ').filter(Boolean), ...tips])].join(' ')
        }

        if (value === null) {
          from.removeAttribute(name)
        } else if (from.getAttribute(name) !== value) {
          from.setAttribute(name, value)
        }
      }
    }
  })
}
