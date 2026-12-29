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

export function keepAttributesOnMorph(match, names) {
  return onLivewireMorphUpdating(({ el, toEl }) => {
    if (!toEl?.setAttribute || !el?.getAttribute || !match(el)) return

    for (const name of typeof names === 'function' ? names(el, toEl) : names) {
      const value = el.getAttribute(name)
      if (value !== null) toEl.setAttribute(name, value)
    }
  })
}

let syncingCurrentLinks = false

export function installCurrentLinkSync() {
  if (syncingCurrentLinks) return

  syncingCurrentLinks = true

  // wire:navigate moves data-current across the links of a persisted element but leaves aria-current:
  // a microtask runs after Livewire's own livewire:navigated listener.
  onLivewireNavigated(() =>
    queueMicrotask(() => {
      for (const link of document.querySelectorAll('[x-persist] a[href]:is([data-current], [aria-current])')) {
        if (!link.hasAttribute('data-current')) {
          link.removeAttribute('aria-current')
        } else if (!link.hasAttribute('aria-current')) {
          link.setAttribute('aria-current', 'page')
        }
      }
    })
  )
}

let syncingIgnoredFields = false

export function installIgnoredFieldSync() {
  if (syncingIgnoredFields || !window.Livewire) return

  syncingIgnoredFields = true

  const attributes = ['aria-invalid', 'data-invalid', 'aria-describedby', 'disabled', 'readonly']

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
