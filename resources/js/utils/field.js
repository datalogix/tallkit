import { dataSelector, queryData } from './naming'

// Internal: sets a control's value (null is '') and dispatches input and change, so Alpine and Livewire see it.
export function setFieldValue(el, value) {
  if (!el) return

  el.value = value?.toString() ?? ''
  el.dispatchEvent(new Event('input', { bubbles: true }))
  el.dispatchEvent(new Event('change', { bubbles: true }))
}

// Internal: checks or unchecks a box and dispatches input and change; nothing when it already is.
export function setFieldChecked(el, checked) {
  if (!el || el.checked === checked) return

  el.checked = checked
  el.dispatchEvent(new Event('input', { bubbles: true }))
  el.dispatchEvent(new Event('change', { bubbles: true }))
}

// Internal: the [data-tallkit-<childKey>] element inside the closest [data-tallkit-<ancestorKey>] around el, or null.
export function findInField(el, childKey, ancestorKey = 'field') {
  return queryData(el?.closest(dataSelector(ancestorKey)), childKey)
}

// Internal: the input of the field control around el.
export function findFieldInput(el) {
  return findInField(el, 'input', 'field-control')
}

// Internal: whether there are items and getChecked is true for each.
export function allChecked(items, getChecked) {
  return items.length > 0 && items.every(getChecked)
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

// Internal: a click on a <label for> target's id calls focus() instead of the browser's default, for a control whose
// focusable part is not target; returns a function that stops it.
export function focusOnLabelClick(target, focus) {
  if (!target?.id) return () => {}

  if (labelTargets.size === 0) document.addEventListener('click', onLabelClick)

  labelTargets.set(target, focus)

  return () => {
    labelTargets.delete(target)

    if (labelTargets.size === 0) document.removeEventListener('click', onLabelClick)
  }
}
