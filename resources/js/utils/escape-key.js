const handled = new WeakMap()

// A transient layer (a tooltip) inside `within` doesn't keep that container from closing on the same Escape.
export function isEscapeHandled(event, within = null) {
  const by = handled.get(event)

  if (!by) return false

  return !(within && by.transient && within.contains(by.trigger))
}

const layers = []

function onEscape(event) {
  if (event.key !== 'Escape' || event.isComposing) return

  while (layers.length && layers[layers.length - 1].popoverElement?.isConnected === false) layers.pop()

  if (!layers.length) window.removeEventListener('keydown', onEscape, true)

  let top = layers[layers.length - 1]

  if (!top) return

  // A tooltip inside an open popover closes with it, so the popover doesn't take a second Escape.
  const below = layers[layers.length - 2]

  if (top.transient && top.ariaTrigger && below?.popoverElement?.contains(top.ariaTrigger)) {
    top.close()
    top = below
  }

  // Read before close(), which may clear the layer's trigger.
  handled.set(event, { transient: !!top.transient, trigger: top.ariaTrigger ?? null })

  const focusWasInside = top.popoverElement?.contains(document.activeElement)

  top.close()

  if (focusWasInside) top.ariaTrigger?.focus?.()
}

export function pushEscapeLayer(layer) {
  removeEscapeLayer(layer)
  layers.push(layer)

  if (layers.length === 1) window.addEventListener('keydown', onEscape, true)
}

export function removeEscapeLayer(layer) {
  const index = layers.indexOf(layer)

  if (index !== -1) layers.splice(index, 1)

  if (!layers.length) window.removeEventListener('keydown', onEscape, true)
}
