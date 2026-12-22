// A tk:text with lines: toggle() opens and closes the clamped text; `long` tells whether the button is needed.
export function textClamp() {
  return {
    expanded: false,
    long: false,

    init() {
      const text = this.$refs.text

      // Open, the button stays to close it; closed, it shows only when the lines cut the text.
      this._measure = () => {
        if (text.isConnected) {
          this.long = this.expanded || text.scrollHeight > text.clientHeight + 1
        }
      }

      // Reports once when it starts observing, so init reads no layout of its own.
      this._resize = new ResizeObserver(() => this._measure())
      this._resize.observe(text)

      // A Livewire update can change the text without changing the size of a clamped box.
      this._mutation = new MutationObserver(() => this.$nextTick(() => this._measure()))
      this._mutation.observe(text, { childList: true, characterData: true, subtree: true })

      // A web font that loads late can make the text longer and keep the height of the box.
      document.fonts?.ready.then(() => this._measure())
    },

    toggle() {
      this.expanded = !this.expanded
      this.$nextTick(() => this._measure())
    },

    // A link or a button in the hidden lines takes the focus from Tab: open the text so it shows.
    expand() {
      if (!this.expanded) {
        this.toggle()
      }
    },

    destroy() {
      this._resize?.disconnect()
      this._mutation?.disconnect()
    }
  }
}
