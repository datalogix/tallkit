// Internal: sticks the element at the top it has in the flow, measured again when the page resizes.
export function stickable() {
  return {
    _resizeObserver: null,

    init() {
      this.updateOffset()

      this._resizeObserver = new ResizeObserver(() => this.updateOffset())
      this._resizeObserver.observe(document.body)
    },

    updateOffset() {
      this.$el.style.position = 'static'
      const top = this.$el.offsetTop
      this.$el.style.position = 'sticky'
      this.$el.style.top = `${top}px`
      this.$el.style.maxHeight = `calc(100dvh - ${top}px)`
    },

    destroy() {
      this._resizeObserver?.disconnect()
    }
  }
}
