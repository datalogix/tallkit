import { dataKey, dataSelector } from './naming'
import { emit } from './event'

export function hasLivewire() {
  return !!window.Livewire
}

export function onLivewireCommit(handler) {
  const off = window.Livewire?.hook('commit', handler)

  return typeof off === 'function' ? off : () => {}
}

export function onLivewireMorphed(handler) {
  const off = window.Livewire?.hook('morphed', handler)

  return typeof off === 'function' ? off : () => {}
}

export function keepAttributesOnMorph(match, names) {
  const off = window.Livewire?.hook('morph.updating', ({ el, toEl }) => {
    if (!toEl?.setAttribute || !el?.getAttribute || !match(el)) return

    for (const name of names) {
      const value = el.getAttribute(name)
      if (value !== null) toEl.setAttribute(name, value)
    }
  })

  return typeof off === 'function' ? off : () => {}
}

let skippingDismissed = false

export function keepDismissed(el) {
  el.hidden = true
  el.setAttribute(dataKey('dismissed'), '')
  el.__tallkitDismissedText = el.textContent

  if (skippingDismissed || !window.Livewire) return

  skippingDismissed = true

  window.Livewire.hook('morph.updating', ({ el: target, toEl, skip }) => {
    if (!target?.hasAttribute?.(dataKey('dismissed'))) return

    const html = toEl?.outerHTML ?? null

    if (target.__tallkitDismissedHtml === undefined && toEl?.textContent === target.__tallkitDismissedText) {
      target.__tallkitDismissedHtml = html
    }

    if (html !== null && html !== target.__tallkitDismissedHtml) {
      target.removeAttribute(dataKey('dismissed'))
      target.hidden = false
      delete target.__tallkitDismissedHtml
      delete target.__tallkitDismissedText

      emit(target, 'restored')

      return
    }

    skip()
  })
}

let syncingIgnoredFields = false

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
