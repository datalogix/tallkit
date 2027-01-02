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

const encoder = new TextEncoder()

// FNV-1a 32-bit over the UTF-8 bytes, as PHP's hash('fnv1a32'), so both sides give the same ids.
export function shortHash(value) {
  let hash = 0x811c9dc5

  for (const byte of encoder.encode(String(value))) {
    hash ^= byte
    hash = Math.imul(hash, 0x01000193)
  }

  return (hash >>> 0).toString(36).padStart(7, '0')
}

const ASCII = {
  a: 'àáâãäåÀÁÂÃÄÅ',
  c: 'çÇ',
  e: 'èéêëÈÉÊË',
  i: 'ìíîïÌÍÎÏ',
  n: 'ñÑ',
  o: 'òóôõöÒÓÔÕÖ',
  u: 'ùúûüÙÚÛÜ',
  y: 'ýÿÝ'
}
const asciiMap = new Map(Object.entries(ASCII).flatMap(([ascii, chars]) => [...chars].map((char) => [char, ascii])))

function slug(value) {
  return [...value]
    .map((char) => asciiMap.get(char) ?? char)
    .join('')
    .replace(/[A-Z]/g, (char) => char.toLowerCase())
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}

const slugPart = (value) => (value === '' || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value) ? value : slug(value))

export function idPart(value) {
  const text = String(value)
  // As idSeparators() in PHP: a value without . [ ] keeps its dashes, so "-a-" never collides with "a".
  const dashed = /[.[\]]/.test(text) ? text.replace(/[.[\]]+/g, '-').replace(/^-+|-+$/g, '') : text
  const part = slugPart(dashed)

  return part !== '' && part === dashed ? part : [part, shortHash(text)].filter((piece) => piece !== '').join('-')
}

const randomPart = () => Math.random().toString(36).slice(2, 10).padEnd(8, '0')

function joinId(prefix, name, suffix) {
  return [PREFIX, slugPart(String(prefix ?? '')), name, slugPart(String(suffix ?? ''))]
    .filter((part) => part !== '')
    .join('-')
}

export function elementId(prefix, name, suffix) {
  return joinId(prefix, idPart(name), suffix)
}

export function randomId(prefix, suffix) {
  return joinId(prefix, randomPart(), suffix)
}
