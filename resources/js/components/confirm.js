import { emit, eventName } from '../utils'

export function confirmDialog({
  name,
  title,
  message,
  confirmLabel,
  cancelLabel,
  phraseHint = 'Type :text to confirm'
}) {
  const defaults = { title, message, confirmLabel, cancelLabel, danger: false, phrase: null }

  return {
    ...defaults,
    phraseHint,
    typed: '',
    pending: null,

    get matched() {
      return !this.phrase || this.typed.trim() === this.phrase
    },

    ask({ title, message, confirm, cancel, danger, phrase } = {}) {
      // A question still open when another comes is answered no: only one dialog, only one answer.
      this.answer(false)

      Object.assign(this, defaults)
      Object.entries({ title, message, confirmLabel: confirm, cancelLabel: cancel, danger }).forEach(([key, value]) => {
        if (value !== null && value !== undefined) this[key] = value
      })

      const text = phrase === null || phrase === undefined ? '' : String(phrase).trim()

      this.phrase = text === '' ? null : text

      return new Promise((resolve) => {
        this.pending = resolve
        emit(document, eventName('modal-show'), { name })
      })
    },

    answer(confirmed) {
      const resolve = this.pending
      // A Confirm reached without the phrase (a stale enabled button) still answers no.
      const answer = confirmed && this.matched

      this.pending = null
      this.typed = ''
      resolve?.(answer)
    }
  }
}
