import { dataSelector } from './utils'

// Asks through the first tk:confirm on the page and resolves to true when the user confirms. Without one (or before
// Alpine starts), the browser's own confirm() asks instead.
export function confirm(options = {}) {
  const question = typeof options === 'string' ? { message: options } : { ...options }
  const dialog = document.querySelector(dataSelector('confirm'))

  if (!dialog || !window.Alpine) return Promise.resolve(window.confirm(question.message ?? question.title ?? ''))

  return window.Alpine.$data(dialog).ask(question)
}
