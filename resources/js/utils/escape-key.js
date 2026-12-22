const handled = new WeakSet()

// Internal: whether an Escape keydown already closed a layer, so another handler leaves it alone.
export function isEscapeHandled(event) {
  return handled.has(event)
}

const layers = []

function onEscape(event) {
  if (event.key !== 'Escape' || event.isComposing) return

  while (layers.length && layers[layers.length - 1].popoverElement?.isConnected === false) layers.pop()

  if (!layers.length) window.removeEventListener('keydown', onEscape, true)

  const top = layers[layers.length - 1]

  if (!top) return

  handled.add(event)

  const focusWasInside = top.popoverElement?.contains(document.activeElement)

  top.close()

  if (focusWasInside) top.ariaTrigger?.focus?.()
}

// Internal: puts layer on top of the stack Escape closes one at a time, topmost first; layer has close() and may
// have popoverElement (dropped once disconnected) and ariaTrigger, focused again when focus was inside it.
export function pushEscapeLayer(layer) {
  removeEscapeLayer(layer)
  layers.push(layer)

  if (layers.length === 1) window.addEventListener('keydown', onEscape, true)
}

// Internal: takes layer off the Escape stack, wherever it is.
export function removeEscapeLayer(layer) {
  const index = layers.indexOf(layer)

  if (index !== -1) layers.splice(index, 1)

  if (!layers.length) window.removeEventListener('keydown', onEscape, true)
}
