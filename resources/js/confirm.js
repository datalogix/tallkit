import { dataSelector } from './utils'

export function confirm(options = {}) {
  const question = typeof options === 'string' ? { message: options } : { ...options }
  const dialog = document.querySelector(dataSelector('confirm'))

  if (!dialog || !window.Alpine) {
    const text = question.message ?? question.title ?? ''
    const phrase = question.phrase === null || question.phrase === undefined ? '' : String(question.phrase).trim()

    // The browser's own prompt has no hint of its own: the phrase to type goes under the question.
    if (phrase !== '') return Promise.resolve((window.prompt(`${text}\n\n${phrase}`, '') ?? '').trim() === phrase)

    return Promise.resolve(window.confirm(text))
  }

  return window.Alpine.$data(dialog).ask(question)
}
