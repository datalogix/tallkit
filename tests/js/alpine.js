import { vi } from 'vitest'

// Just enough of Alpine for mixins tested without it: `@event` bindings become listeners, the rest is kept for reading.
export function fakeAlpine() {
  const bindings = new WeakMap()
  const removed = new WeakMap()

  window.Alpine = {
    bind: vi.fn((el, values) => {
      bindings.set(el, { ...bindings.get(el), ...values })

      Object.entries(values)
        .filter(([key]) => key.startsWith('@'))
        .forEach(([key, handler]) => el.addEventListener(key.slice(1), handler))
    }),
    onElRemoved: vi.fn((el, callback) => removed.set(el, callback)),
    effect: vi.fn((callback) => {
      callback()
      return callback
    }),
    release: vi.fn()
  }

  return {
    binding: (el, key) => bindings.get(el)?.[key],
    remove: (el) => removed.get(el)?.()
  }
}

export function mount(data, root, ...args) {
  Object.assign(data, {
    $root: root,
    $el: root,
    $nextTick: (callback) => callback?.()
  })

  data.init?.(...args)

  return data
}

export function html(markup) {
  document.body.innerHTML = markup

  return document.body.firstElementChild
}
