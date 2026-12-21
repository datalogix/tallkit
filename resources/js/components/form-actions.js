// The bar is `sticky bottom-0` with a 1px overhang (`-bottom-px`): while it is stuck, that pixel is
// out of the viewport, so it is no longer fully visible, which marks it `data-stuck`.
export function formActions() {
  return {
    stuck: false,
    _intersectionObserver: null,
    _focusRoot: null,
    _onFocusIn: null,

    init() {
      this._intersectionObserver = new IntersectionObserver(([entry]) => this.setStuck(entry), { threshold: [1] })
      this._intersectionObserver.observe(this.$el)

      this._focusRoot = this.$el.closest('form') ?? this.$el.parentElement
      this._onFocusIn = (event) => this.revealFocused(event.target)
      this._focusRoot?.addEventListener('focusin', this._onFocusIn)
    },

    setStuck({ intersectionRatio, boundingClientRect, rootBounds }) {
      this.stuck = intersectionRatio < 1 && !!rootBounds && boundingClientRect.bottom >= rootBounds.bottom
      this.$el.toggleAttribute('data-stuck', this.stuck)
    },

    // A field focused under the stuck bar (by Tab or a click on its label) scrolls up above it.
    revealFocused(target) {
      if (!this.stuck || !target || this.$el.contains(target)) return

      const overlap = target.getBoundingClientRect().bottom - this.$el.getBoundingClientRect().top

      if (overlap <= 0) return

      const margin = target.style.scrollMarginBottom
      target.style.scrollMarginBottom = `${this.$el.offsetHeight + 8}px`
      target.scrollIntoView({ block: 'nearest' })
      target.style.scrollMarginBottom = margin
    },

    destroy() {
      this._intersectionObserver?.disconnect()
      this._focusRoot?.removeEventListener('focusin', this._onFocusIn)
    }
  }
}
