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
      // Each opening asks again: what was typed last time doesn't carry over.
      clear = () => {
        this.typed = ''
      }
      dialog = this.$el.closest('dialog')
      dialog?.addEventListener('close', clear)
    },

    destroy() {
      dialog?.removeEventListener('close', clear)
    }
  }
}
