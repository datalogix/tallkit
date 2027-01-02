export function confirmPhrase(phrase = '') {
  let dialog = null
  let clear = null

  return {
    phrase: String(phrase).trim(),
    typed: '',

    get matched() {
      return this.typed.trim() === this.phrase
    },

    init() {
      // Each opening asks again: what was typed last time doesn't carry over. The modal's own `closed`
      // is the one to trust, since a dialog with closedby="none" may not fire the native `close`.
      clear = () => {
        this.typed = ''
      }
      dialog = this.$el.closest('dialog')
      dialog?.addEventListener('close', clear)
      dialog?.addEventListener('closed', clear)
    },

    destroy() {
      dialog?.removeEventListener('close', clear)
      dialog?.removeEventListener('closed', clear)
    }
  }
}
