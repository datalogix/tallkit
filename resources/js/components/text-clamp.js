export function textClamp() {
  return {
    expanded: false,
    long: false,

    init() {
      const text = this.$refs.text

      // Open, the button stays to close it; closed, it shows only when the lines cut the text.
      this._measure = () => {
        this.long = this.expanded || text.scrollHeight > text.clientHeight + 1
      }

      this._resize = new ResizeObserver(() => this._measure())
      this._resize.observe(text)

      // A Livewire update can change the text without changing the size of a clamped box.
      this._mutation = new MutationObserver(() => this.$nextTick(() => this._measure()))
      this._mutation.observe(text, { childList: true, characterData: true, subtree: true })

      this._measure()
    },

    toggle() {
      this.expanded = !this.expanded
      this.$nextTick(() => this._measure())
    },

    destroy() {
      this._resize?.disconnect()
      this._mutation?.disconnect()
    }
  }
}
