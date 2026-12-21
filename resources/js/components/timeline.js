// A timeline with `max` shows its first items and a button for the rest. The list may change on a Livewire
// update, so the hidden items are worked out again whenever its children change.
export function timeline({ max }) {
  return {
    expanded: false,
    hidden: 0,
    _observer: null,

    init() {
      this.update()
      this._observer = new MutationObserver(() => this.update())
      this._observer.observe(this.$refs.list, { childList: true, attributeFilter: ['hidden'], subtree: true })
    },

    update() {
      const items = [...this.$refs.list.children]

      this.hidden = this.expanded ? 0 : Math.max(items.length - max, 0)
      items.forEach((item, index) => item.toggleAttribute('hidden', !this.expanded && index >= max))
    },

    // The button goes away with the last hidden item, so the focus moves to the first item it revealed.
    expand() {
      const first = this.$refs.list.children[max]

      this.expanded = true
      this.update()

      if (first) {
        first.tabIndex = -1
        first.focus()
      }
    },

    destroy() {
      this._observer?.disconnect()
    }
  }
}
