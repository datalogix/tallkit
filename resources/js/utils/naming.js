export const PREFIX = 'tallkit'

export function eventName(name) {
  return `${PREFIX}:${name}`
}

export function storageKey(...parts) {
  return parts.every((part) => part !== null && part !== undefined && part !== '') ? [PREFIX, ...parts].join('.') : null
}

export function globalKey(name) {
  return `__${PREFIX}${name}`
}

export const TOAST_CONTAINER_KEY = globalKey('ToastContainer')
export const TOAST_READY_KEY = globalKey('ToastReady')
export const TOAST_QUEUE_KEY = globalKey('ToastQueue')

export function dataKey(name) {
  return `data-${PREFIX}-${name}`
}

export function dataSelector(name, value) {
  return value !== null && value !== undefined && value !== ''
    ? `[${dataKey(name)}="${CSS.escape(String(value))}"]`
    : `[${dataKey(name)}]`
}

export function queryData(root, name, value) {
  return root?.querySelector(dataSelector(name, value)) ?? null
}

export function queryAllData(root, name, value) {
  return Array.from(root?.querySelectorAll(dataSelector(name, value)) ?? [])
}

export function shortHash(value) {
  let hash = 0x811c9dc5

  for (let i = 0; i < value.length; i++) {
    hash ^= value.charCodeAt(i)
    hash = Math.imul(hash, 0x01000193)
  }

  return (hash >>> 0).toString(36)
}

function slug(str) {
  if (str == null) return ''

  return String(str)
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/_/g, '-')
    .replace(/[^a-z0-9\s-]/gi, '')
    .replace(/[\s-]+/g, '-')
    .replace(/^-|-$/g, '')
    .toLowerCase()
}

const slugPart = (value) => (value === '' || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value) ? value : slug(value))

export function idPart(value) {
  const text = String(value)
  const dashed = text.replace(/[.[\]]+/g, '-').replace(/^-|-$/g, '')
  const part = slugPart(dashed)

  return part !== '' && part === dashed ? part : [part, shortHash(text)].filter((piece) => piece !== '').join('-')
}

const randomPart = () => Math.random().toString(36).slice(2, 10).padEnd(8, '0')

export function generateId(prefix, name, suffix) {
  return [
    PREFIX,
    slugPart(String(prefix ?? '')),
    name == null ? randomPart() : idPart(name),
    slugPart(String(suffix ?? ''))
  ]
    .filter((part) => part !== '')
    .join('-')
}
