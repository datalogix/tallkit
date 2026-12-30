import { announce } from './announce'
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
  let marked = false

  root.addEventListener(
    'invalid',
    (event) => {
      if (event.target !== proxy()) return

      // The proxy is not seen: the control takes the focus and shows the error.
      event.preventDefault()

      const target = control()

      if (!target) return

      target.setAttribute('aria-invalid', 'true')
      target.setAttribute('data-invalid', '')
      marked = true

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

    target?.setCustomValidity?.(empty ? message : '')

    if (!empty && marked) {
      control()?.removeAttribute('aria-invalid')
      control()?.removeAttribute('data-invalid')
      marked = false
    }
  }
}
