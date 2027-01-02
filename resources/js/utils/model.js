import { toMilliseconds } from './timer'

export function wireModel(element) {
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

export function modelModifiers(modifier) {
  const mods = String(modifier ?? '')
    .split('.')
    .filter(Boolean)
  const liveAt = mods.indexOf('live')
  const live = liveAt !== -1
  const lazy = !live && mods.includes('lazy')
  const local = live ? mods.slice(0, liveAt) : mods
  const network = live ? mods.slice(liveAt + 1) : lazy ? ['change'] : []
  const debounceAt = network.indexOf('debounce')

  return {
    live,
    lazy,
    syncOn: local.includes('blur') ? 'blur' : local.includes('change') || local.includes('lazy') ? 'change' : 'input',
    commitOn: network.includes('blur') ? 'blur' : network.includes('change') ? 'change' : null,
    debounce: debounceAt === -1 ? 150 : toMilliseconds(network[debounceAt + 1], 150)
  }
}

export function hasBlurModel(field) {
  return (
    !!field &&
    [...field.attributes].some((attr) => /^(wire:model|x-model)\b/.test(attr.name) && /\.blur\b/.test(attr.name))
  )
}

export function blurOnFocusLeave(root, field, onBlur = () => field.dispatchEvent(new Event('blur'))) {
  if (!root || !field) return () => {}

  const onFocusOut = (e) => {
    if (e.target === field) return
    if (e.relatedTarget && root.contains(e.relatedTarget)) return

    onBlur()
  }

  root.addEventListener('focusout', onFocusOut)

  return () => root.removeEventListener('focusout', onFocusOut)
}
