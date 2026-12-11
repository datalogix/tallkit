import { emit, eventName } from '../utils'

// The dialog of tk:confirm, which tallkit.confirm() asks through: the texts are the question's, else the defaults the
// view translated.
export function confirmDialog({ name, title, message, confirmLabel, cancelLabel }) {
  const defaults = { title, message, confirmLabel, cancelLabel, danger: false }

  return {
    ...defaults,
    pending: null,

    ask({ title, message, confirm, cancel, danger } = {}) {
      // A question still open when another comes is answered no: only one dialog, only one answer.
      this.answer(false)

      Object.assign(this, defaults)
      Object.entries({ title, message, confirmLabel: confirm, cancelLabel: cancel, danger }).forEach(([key, value]) => {
        if (value !== null && value !== undefined) this[key] = value
      })

      return new Promise((resolve) => {
        this.pending = resolve
        emit(document, eventName('modal-show'), { name })
      })
    },

    answer(confirmed) {
      const resolve = this.pending

      this.pending = null
      resolve?.(confirmed)
    }
  }
}
