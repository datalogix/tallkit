import { PREFIX, dataKey, dataSelector } from './naming'
import { emit } from './event'

// Internal: whether Livewire is on the page.
export function hasLivewire() {
  return !!window.Livewire
}

// Internal: Livewire's commit hook; returns its stop function, a no-op when Livewire is absent.
export function onLivewireCommit(handler) {
  const off = window.Livewire?.hook('commit', handler)

  return typeof off === 'function' ? off : () => {}
}

// Internal: Livewire's morphed hook; returns its stop function, a no-op when Livewire is absent.
export function onLivewireMorphed(handler) {
  const off = window.Livewire?.hook('morphed', handler)

  return typeof off === 'function' ? off : () => {}
}

// Internal: Livewire's morph.updating hook; returns its stop function, a no-op when Livewire is absent.
export function onLivewireMorphUpdating(handler) {
  const off = window.Livewire?.hook('morph.updating', handler)

  return typeof off === 'function' ? off : () => {}
}

// Internal: keeps the browser's value of the attributes in names on the elements match() accepts when Livewire morphs
// them (state the script set, such as aria-expanded); an attribute the element doesn't have is left to the server's.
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

// Internal: hides a dismissed element and keeps it hidden through Livewire morphs while the server renders it the
// same; once its HTML changes it shows again and gets a `restored` event.
export function keepDismissed(el) {
  el.hidden = true
  el.setAttribute(dataKey('dismissed'), '')
  el[DISMISSED_TEXT] = el.textContent

  if (skippingDismissed || !window.Livewire) return

  skippingDismissed = true

  window.Livewire.hook('morph.updating', ({ el: target, toEl, skip }) => {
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

// Internal: copies the validation and state attributes (aria-invalid, aria-describedby, disabled...) from the server's
// HTML onto wire:ignore'd controls, which Livewire would leave stale; tooltip ids in aria-describedby are kept. Once.
export function syncIgnoredFieldState() {
  if (syncingIgnoredFields || !window.Livewire) return

  syncingIgnoredFields = true

  const attributes = ['aria-invalid', 'data-invalid', 'aria-describedby', 'disabled', 'readonly']

  window.Livewire.hook('morph.updating', ({ el, toEl }) => {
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
