import { TOAST_CONTAINER_KEY, TOAST_QUEUE_KEY, TOAST_READY_KEY, emit, eventName, generateId } from './utils'

// tallkit.toast(): an options object, or the message, title, type, duration, position, progress, size, invert,
// actions and id in that order, as the PHP toast(). Returns the toast's id; with no arguments, the per-type
// shortcuts, promise() and close(id). Toasts sent before the toast area is ready are queued for it.
export function toast(...args) {
  if (args.length === 0) {
    return {
      success: (...props) => toast({ ...parseArgs(...props), type: 'success' }),
      error: (...props) => toast({ ...parseArgs(...props), type: 'error' }),
      info: (...props) => toast({ ...parseArgs(...props), type: 'info' }),
      warning: (...props) => toast({ ...parseArgs(...props), type: 'warning' }),
      loading: (...props) =>
        toast({ duration: false, progress: false, swipe: false, ...parseArgs(...props), type: 'loading' }),
      promise: (promise, messages = {}) => {
        const target = findContainer()

        if (target) return target.promise(promise, messages)

        ;(window[TOAST_QUEUE_KEY] ??= []).push({ promise, messages })

        return promise
      },
      close: (id) => sendToastEvent(eventName('toast-close'), { id })
    }
  }

  const detail = { ...parseArgs(...args) }
  detail.id ??= generateId('toast')

  sendToastEvent(eventName('toast'), detail)

  return detail.id
}

const findContainer = () => {
  const el = window[TOAST_READY_KEY] ? window[TOAST_CONTAINER_KEY] : null

  return el?.isConnected && window.Alpine ? window.Alpine.$data(el) : null
}

// Internal: dispatches a toast event on the document, or queues it until the toast area is ready.
export function sendToastEvent(event, detail) {
  if (window[TOAST_READY_KEY]) {
    emit(document, event, detail)
  } else {
    ;(window[TOAST_QUEUE_KEY] ??= []).push({ event, detail })
  }
}

const parseArgs = (...args) => {
  if (typeof args[0] === 'object' && args[0] !== null && !Array.isArray(args[0])) {
    return args[0]
  }

  const [message, title, type, duration, position, progress, size, invert, actions, id] = args
  const detail = { message, title, type, duration, position, progress, size, invert, actions, id }

  return Object.fromEntries(Object.entries(detail).filter(([, value]) => value !== null && value !== undefined))
}
