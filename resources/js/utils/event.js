// Internal: dispatches a CustomEvent (not bubbling unless asked) and returns it, or null for a missing el or with
// later, which dispatches it in a microtask.
export function emit(el, name, detail = {}, { later = false, bubbles = false, cancelable = false } = {}) {
  if (!el) return null

  const event = new CustomEvent(name, { detail, bubbles, cancelable })

  if (later) {
    queueMicrotask(() => el.dispatchEvent(event))
    return null
  }

  el.dispatchEvent(event)

  return event
}

// Internal: listens on target until Alpine removes root; returns a function that stops earlier.
export function listenWhileConnected(root, target, type, handler) {
  if (!target) return () => {}

  const controller = new AbortController()

  target.addEventListener(type, handler, { signal: controller.signal })
  window.Alpine.onElRemoved(root, () => controller.abort())

  return () => controller.abort()
}

// Internal: calls callback after form resets (a task later, once the fields hold their reset values) while root is on
// the page; returns a function that stops listening.
export function onFormReset(root, form, callback) {
  return listenWhileConnected(root, form, 'reset', () =>
    setTimeout(() => {
      if (root.isConnected) callback()
    })
  )
}
