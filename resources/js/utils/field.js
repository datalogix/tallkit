import { announce } from './announce'
import { onLivewireMorphUpdating } from './livewire'
import { dataKey, dataSelector, queryData } from './naming'

export function setFieldValue(el, value) {
  if (!el) return

  el.value = value?.toString() ?? ''
  el.dispatchEvent(new Event('input', { bubbles: true }))
  el.dispatchEvent(new Event('change', { bubbles: true }))
}

export function setFieldChecked(el, checked) {
  if (!el || el.checked === checked) return

  el.checked = checked
  el.dispatchEvent(new Event('input', { bubbles: true }))
  el.dispatchEvent(new Event('change', { bubbles: true }))
}

export function findInField(el, childKey, ancestorKey = 'field') {
  return queryData(el?.closest(dataSelector(ancestorKey)), childKey)
}

export function findFieldInput(el) {
  return findInField(el, 'input', 'field-control')
}

const labelTargets = new Map()

function onLabelClick(e) {
  const label = e.target?.closest?.('label')
  const target = label?.htmlFor ? document.getElementById(label.htmlFor) : null
  const focus = target && labelTargets.get(target)

  if (!focus) return

  e.preventDefault()
  focus()
}

// A span label (for an element that can't be a <label for> target) reaches the control through aria-labelledby.
export function focusLabelledTarget(label) {
  if (!label?.id) return false

  for (const [target, focus] of labelTargets) {
    if (target.getAttribute('aria-labelledby')?.split(/\s+/).includes(label.id)) {
      focus()
      return true
    }
  }

  return false
}

export function hasLabelFocus(target) {
  return labelTargets.has(target)
}

export function focusOnLabelClick(target, focus) {
  if (!target?.id) return () => {}

  if (labelTargets.size === 0) document.addEventListener('click', onLabelClick)

  labelTargets.set(target, focus)

  return () => {
    labelTargets.delete(target)

    if (labelTargets.size === 0) document.removeEventListener('click', onLabelClick)
  }
}

// Several checks share an element's custom validity: each one sets or clears its own message.
export function setValidityMessage(el, key, message) {
  if (!el?.setCustomValidity) return

  const messages = (el._tallkitValidity ??= {})

  if (message) messages[key] = message
  else delete messages[key]

  el.setCustomValidity(messages.typed ?? Object.values(messages)[0] ?? '')
}

let keepingMarks = false

// Marks set in the browser (a wrong typed date, an empty required picker) would be dropped by a Livewire morph while the
// custom validity stays: the incoming element gets them, and whether the server marked it too is kept apart.
function keepMarksOnMorph() {
  if (keepingMarks || !window.Livewire) return

  keepingMarks = true

  onLivewireMorphUpdating(({ el, toEl }) => {
    const marks = el?._tallkitMarks

    if (!marks?.keys.size || !toEl?.setAttribute) return

    marks.server = toEl.getAttribute('aria-invalid') === 'true'
    toEl.setAttribute('aria-invalid', 'true')
    toEl.setAttribute('data-invalid', '')
  })
}

export function markInvalid(el, key) {
  if (!el) return

  el._tallkitMarks ??= { keys: new Set(), server: el.getAttribute('aria-invalid') === 'true' }
  el._tallkitMarks.keys.add(key)
  el.setAttribute('aria-invalid', 'true')
  el.setAttribute('data-invalid', '')

  keepMarksOnMorph()
}

export function unmarkInvalid(el, key) {
  const marks = el?._tallkitMarks

  if (!marks?.keys.delete(key) || marks.keys.size) return

  delete el._tallkitMarks

  if (marks.server) return

  el.removeAttribute('aria-invalid')
  el.removeAttribute('data-invalid')
}

// Marked only by a check in the browser, not by the server's validation.
export function isClientInvalid(el) {
  return !!el?._tallkitMarks?.keys.size && !el._tallkitMarks.server
}

// A message for a value typed in a field: its custom validity, aria-invalid while it is wrong, announced once.
export function typedError(el, message) {
  if (!el) return

  if (!message) {
    setValidityMessage(el, 'typed', null)
    unmarkInvalid(el, 'typed')

    return
  }

  if (el.validationMessage !== message) announce(message, 'assertive')

  setValidityMessage(el, 'typed', message)
  markInvalid(el, 'typed')
}

// A required picker keeps its value in a hidden input, which the browser never validates: the visible text input
// takes the message, or a proxy input when the control is a button. The message sits on the control, where a Livewire
// update (`:required`) changes it.
export function requireValue(root, isEmpty) {
  const control = () => {
    const found = queryData(root, 'control')

    return found?.matches('input') ? found : (queryData(found, 'input') ?? found)
  }
  const proxy = () => queryData(root, 'required-proxy')
  let checked = null

  const sync = () => {
    const target = proxy() ?? control()
    const message = control()?.getAttribute(dataKey('required-message')) || null
    const empty = !!message && isEmpty()

    // Only what this check set is taken back: the control may have a custom validity of its own.
    if (checked && checked !== target && checked._tallkitValidity?.required)
      setValidityMessage(checked, 'required', null)

    checked = target

    const off = !message || !!control()?.hasAttribute('disabled')

    // Set only when it changes: this runs on every change of disabled, the proxy's own included.
    if (proxy() && proxy().disabled !== off) proxy().disabled = off

    if (message || target?._tallkitValidity?.required) setValidityMessage(target, 'required', empty ? message : null)

    if (!empty) unmarkInvalid(control(), 'required')
  }

  root.addEventListener(
    'invalid',
    (event) => {
      const target = control()

      if (event.target !== proxy() || !target) return

      // Not cancelled, or the browser would report the next invalid field: the proxy lies over the control, so the
      // browser's message points at it.
      const box = target.getBoundingClientRect()
      const style = event.target.style

      Object.assign(style, {
        width: `${box.width}px`,
        height: `${box.height}px`,
        translate: 'none',
        clip: 'auto',
        clipPath: 'none',
        opacity: '0',
        pointerEvents: 'none'
      })

      // Measured once sized: a flex parent centres it.
      const own = event.target.getBoundingClientRect()

      style.translate = `${box.left - own.left}px ${box.top - own.top}px`

      markInvalid(target, 'required')

      const first = Array.from(event.target.form?.elements ?? []).find((el) => el.willValidate && !el.validity.valid)

      if (first === event.target) announce(event.target.validationMessage, 'assertive')
    },
    true
  )

  // The browser focuses the first invalid proxy: while it has focus it takes the control's name, so a screen reader
  // says which field it is.
  const named = ['aria-label', 'aria-labelledby', 'aria-describedby']

  root.addEventListener('focusin', (event) => {
    const target = control()

    if (event.target !== proxy() || !target) return

    event.target.removeAttribute('aria-hidden')
    event.target.setAttribute('aria-invalid', 'true')
    event.target.setAttribute('aria-required', 'true')

    for (const name of named) {
      if (target.hasAttribute(name)) event.target.setAttribute(name, target.getAttribute(name))
    }
  })

  root.addEventListener('focusout', (event) => {
    if (event.target !== proxy()) return

    event.target.setAttribute('aria-hidden', 'true')

    for (const name of ['aria-invalid', 'aria-required', ...named]) event.target.removeAttribute(name)
  })

  // The browser focused the proxy: a key goes to the control, Enter, Space and ArrowDown open it.
  root.addEventListener('keydown', (event) => {
    if (event.target !== proxy() || ['Tab', 'Shift', 'Control', 'Alt', 'Meta'].includes(event.key)) return

    const target = control()

    if (!target) return

    event.preventDefault()
    target.focus()

    if (['Enter', ' ', 'ArrowDown'].includes(event.key)) target.click()
  })

  if (typeof MutationObserver !== 'undefined') {
    const observer = new MutationObserver(sync)

    observer.observe(root, {
      subtree: true,
      attributes: true,
      attributeFilter: [dataKey('required-message'), 'disabled']
    })
    window.Alpine?.onElRemoved?.(root, () => observer.disconnect())
  }

  return sync
}
