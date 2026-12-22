import { slug } from './string'

// Internal: the prefix of every data attribute, event, storage key and global, TALLKit::PREFIX in PHP.
export const PREFIX = 'tallkit'

// Internal: "tallkit:name", the name of a package event, as TALLKit::eventName().
export function eventName(name) {
  return `${PREFIX}:${name}`
}

// "tallkit.part.part", as TALLKit::storageKey(); null when a part is missing, so nothing is stored under a key
// that would be shared by every component without a name.
export function storageKey(...parts) {
  return parts.every((part) => part !== null && part !== undefined && part !== '') ? [PREFIX, ...parts].join('.') : null
}

// The name of a property the script keeps on window or on an element, "__tallkitToastQueue", as
// TALLKit::globalKey() in PHP writes it for an inline script.
export function globalKey(name) {
  return `__${PREFIX}${name}`
}

// The toast area and the toasts sent before it is ready; resources/views/toast/flashed.blade.php queues there too.
export const TOAST_CONTAINER_KEY = globalKey('ToastContainer')
export const TOAST_READY_KEY = globalKey('ToastReady')
export const TOAST_QUEUE_KEY = globalKey('ToastQueue')

// Internal: "data-tallkit-name", as TALLKit::dataKey().
export function dataKey(name) {
  return `data-${PREFIX}-${name}`
}

// Internal: "[data-tallkit-name]", or "[data-tallkit-name=\"value\"]" (escaped) when value is not null or ''.
export function dataSelector(name, value) {
  return value !== null && value !== undefined && value !== ''
    ? `[${dataKey(name)}="${CSS.escape(String(value))}"]`
    : `[${dataKey(name)}]`
}

// Internal: the first element under root that matches dataSelector(name, value), or null (also for a missing root).
export function queryData(root, name, value) {
  return root?.querySelector(dataSelector(name, value)) ?? null
}

// Internal: every element under root that matches dataSelector(name, value), as an array.
export function queryAllData(root, name, value) {
  return Array.from(root?.querySelectorAll(dataSelector(name, value)) ?? [])
}

// An id for the browser's own elements: "tallkit-prefix-name-suffix", slugged as a whole, a random name when none is
// given. TALLKit::generateId() also keeps apart the names that slug the same (with a hash): an id made in PHP is
// never rebuilt here, it is read from the page.
export function generateId(prefix, name, suffix) {
  return slug([PREFIX, prefix, name ?? Math.random().toString(36).slice(2, 9), suffix].filter(Boolean).join('-')) ?? ''
}
