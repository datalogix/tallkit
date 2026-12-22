import { hasSystemModifier, resolveShortcut } from './shortcut'

// Internal: Alpine.bind() on an element or a list of them; bindings may be a function of (element, index).
export function bind(el, bindings) {
  const elements = el instanceof Element ? [el] : el

  Array.from(elements ?? [])
    .filter((element) => element instanceof Element)
    .forEach((element, index) => {
      window.Alpine.bind(element, typeof bindings === 'function' ? bindings(element, index) : bindings)
    })
}

// Internal: runs callback on a document keydown of shortcut (mod.k...) and prevents its default unless it returns
// false. A shortcut without ctrl/cmd/alt is ignored while the user types in a field.
export function bindShortcut(el, shortcut, callback) {
  const typable = !hasSystemModifier(shortcut)

  bind(el, {
    [`@keydown.${resolveShortcut(shortcut)}.document`](event) {
      if (typable && isTypingIn(event.target)) return

      if (callback(event) === false) return

      event.preventDefault()
    }
  })
}

const NON_TEXT_INPUTS = ['checkbox', 'radio', 'button', 'submit', 'reset', 'range', 'color', 'file', 'image']

// Internal: whether target takes typed text: a text input, textarea, select or contenteditable.
export function isTypingIn(target) {
  if (!(target instanceof Element)) return false

  if (target.isContentEditable || target.closest('[contenteditable]:not([contenteditable="false"])')) return true
  if (target.matches('textarea, select')) return true

  return target.matches('input') && !NON_TEXT_INPUTS.includes(target.type)
}
