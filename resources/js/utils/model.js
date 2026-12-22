// Internal: { name, modifier } of the element's wire:model (modifier as "live.debounce.500ms", '' without), or null.
export function getWireModelInfo(element) {
  if (!element) return null

  for (const attr of element.attributes) {
    if (attr.name.startsWith('wire:model')) {
      const modifier = attr.name.includes('.') ? attr.name.split('.').slice(1).join('.') : ''

      return {
        name: attr.value,
        modifier
      }
    }
  }

  return null
}

// Internal: whether field's wire:model or x-model has the .blur modifier.
export function hasBlurModel(field) {
  return (
    !!field &&
    [...field.attributes].some((attr) => /^(wire:model|x-model)\b/.test(attr.name) && /\.blur\b/.test(attr.name))
  )
}

// Internal: calls onBlur (a blur event on field by default) when focus leaves root from one of its parts other than
// field, so a .blur model updates for a control made of several focusable parts.
export function blurOnFocusLeave(root, field, onBlur = () => field.dispatchEvent(new Event('blur'))) {
  if (!root || !field) return

  root.addEventListener('focusout', (e) => {
    if (e.target === field) return
    if (e.relatedTarget && root.contains(e.relatedTarget)) return

    onBlur()
  })
}
