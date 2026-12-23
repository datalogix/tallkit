import { dataSelector } from './utils'

export function confirm(options = {}) {
  const question = typeof options === 'string' ? { message: options } : { ...options }
  const dialog = document.querySelector(dataSelector('confirm'))

  if (!dialog || !window.Alpine) return Promise.resolve(window.confirm(question.message ?? question.title ?? ''))

  return window.Alpine.$data(dialog).ask(question)
}
