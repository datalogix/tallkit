import { PREFIX, dataKey, dataSelector } from './naming'
import { emit } from './event'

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

    for (const name of names) {
      const value = el.getAttribute(name)
      if (value !== null) toEl.setAttribute(name, value)
    }
  })
}

// What keepDismissed() keeps on a dismissed element, under keys no other script uses.
const DISMISSED_TEXT = Symbol(`${PREFIX}DismissedText`)
const DISMISSED_HTML = Symbol(`${PREFIX}DismissedHtml`)

let skippingDismissed = false

export function keepDismissed(el) {
  el.hidden = true
  el.setAttribute(dataKey('dismissed'), '')
  el[DISMISSED_TEXT] = el.textContent

  if (skippingDismissed || !window.Livewire) return

  skippingDismissed = true

  onLivewireMorphUpdating(({ el: target, toEl, skip }) => {
    if (!target?.hasAttribute?.(dataKey('dismissed'))) return

    const html = toEl?.outerHTML ?? null

    if (target[DISMISSED_HTML] === undefined && toEl?.textContent === target[DISMISSED_TEXT]) {
      target[DISMISSED_HTML] = html
    }

    if (html !== null && html !== target[DISMISSED_HTML]) {
      target.removeAttribute(dataKey('dismissed'))
      target.hidden = false
      delete target[DISMISSED_HTML]
      delete target[DISMISSED_TEXT]

      emit(target, 'restored')

      return
    }

    skip()
  })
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
