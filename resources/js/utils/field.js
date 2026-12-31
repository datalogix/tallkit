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
// takes the message, or a proxy input rendered by the server when the control is a button.
export function requireValue(root, field) {
  const message = field?.getAttribute(dataKey('required-message'))

  if (!message) return null

  const control = () => {
    const found = queryData(root, 'control')

    return found?.matches('input') ? found : (queryData(found, 'input') ?? found)
  }
  const proxy = () => queryData(root, 'required-proxy')

  root.addEventListener(
    'invalid',
    (event) => {
      if (event.target !== proxy()) return

      // The proxy is not seen: the control takes the focus and shows the error.
      event.preventDefault()

      const target = control()

      if (!target) return

      markInvalid(target, 'required')

      const first = Array.from(event.target.form?.elements ?? []).find((el) => el.willValidate && !el.validity.valid)

      if (first !== event.target) return

      setTimeout(() => target.focus())
      announce(message, 'assertive')
    },
    true
  )

  return (empty) => {
    const target = proxy() ?? control()

    if (proxy()) proxy().disabled = !!control()?.disabled

    setValidityMessage(target, 'required', empty ? message : null)

    if (!empty) unmarkInvalid(control(), 'required')
  }
}
