import { dataSelector, getTransitionTimeout } from '../utils'

// tk:nav.indicator: slides a marker to the nav's current link (a line on the side `mode` names), following hover,
// resizes and wire:navigate.
export function navIndicator({ mode = null } = {}) {
  return {
    _visibilityTimeout: null,
    _frame: null,
    // Declared so Alpine keeps them on this component: an undeclared key is written to the outermost x-data.
    _nav: null,
    _onMove: null,
    _onNavigated: null,
    _resizeObserver: null,
    _mutationObserver: null,
    _link: null,

    init() {
      this.unnestPersist()

      this._onMove = this.move.bind(this)
      this._onNavigated = () => {
        this.observe()
        this.move()
      }

      document.addEventListener('livewire:navigated', this._onNavigated)
      window.addEventListener('resize', this._onMove)

      this.observe()
      this.$nextTick(() => this.move())
    },

    // The indicator is @persist-ed so it slides between pages. Inside an element the app persists
    // too (a persisted sidebar), Livewire loses the nested one: it takes both out of the page and
    // puts the outer one back first, so the inner one has nowhere to go. Dropping the inner
    // x-persist lets the indicator travel with the outer element instead.
    unnestPersist() {
      const wrapper = this.$el.parentElement

      if (wrapper?.hasAttribute('x-persist') && wrapper.parentElement?.closest('[x-persist]')) {
        wrapper.removeAttribute('x-persist')
      }
    },

    observe() {
      const nav = this.findNav(this.$el)

      if (nav === this._nav) return

      this.unobserve()
      this._nav = nav

      if (!nav) return

      this._resizeObserver = new ResizeObserver(this._onMove)
      this._resizeObserver.observe(nav)
      nav.querySelectorAll('a').forEach((link) => this._resizeObserver.observe(link))

      this._mutationObserver = new MutationObserver(this._onMove)
      this._mutationObserver.observe(nav, { subtree: true, childList: true, attributeFilter: ['data-current'] })

      nav.addEventListener('scroll', this._onMove, { passive: true })
    },

    unobserve() {
      this._resizeObserver?.disconnect()
      this._mutationObserver?.disconnect()
      this._nav?.removeEventListener('scroll', this._onMove)
    },

    destroy() {
      document.removeEventListener('livewire:navigated', this._onNavigated)
      window.removeEventListener('resize', this._onMove)
      this.unobserve()
      cancelAnimationFrame(this._frame)
      clearTimeout(this._visibilityTimeout)
    },

    findNav(el) {
      let node = el

      while (node) {
        const sibling = node.previousElementSibling

        if (sibling?.matches(dataSelector('nav'))) {
          return sibling
        }

        node = node.parentElement
      }

      return null
    },

    move() {
      if (this._frame) return

      this._frame = requestAnimationFrame(() => {
        this._frame = null

        const indicator = this.$el
        const nav = this._nav
        const link = nav?.querySelector('a[data-current]')

        if (!link) return

        const linkRect = link.getBoundingClientRect()
        // The same link resized or moved (a sidebar collapsing, the window resizing): follow it at once.
        // Only a change of link slides.
        const sameLink = link === this._link

        this._link = link
        indicator.style.transition = sameLink ? 'none' : ''

        const navRect = nav.getBoundingClientRect()

        // Measured from the indicator's containing block, so a link nested in a positioned
        // element (an expandable nav group) is placed as well as a direct child of the nav.
        // The nav's scroll goes in `translate`, which has no transition: scrolling moves the
        // indicator with the link at once, while a change of link still slides (`transform`).
        const parent = indicator.offsetParent ?? document.body
        const parentRect = parent.getBoundingClientRect()
        const x = linkRect.left - parentRect.left - parent.clientLeft + parent.scrollLeft + nav.scrollLeft
        const y = linkRect.top - parentRect.top - parent.clientTop + parent.scrollTop + nav.scrollTop

        indicator.style.translate = `${-nav.scrollLeft}px ${-nav.scrollTop}px`

        if (
          linkRect.width <= 0 ||
          linkRect.height <= 0 ||
          linkRect.right <= navRect.left ||
          linkRect.left >= navRect.right ||
          linkRect.bottom <= navRect.top ||
          linkRect.top >= navRect.bottom
        ) {
          indicator.style.opacity = '0'
          return
        }

        indicator.style.opacity = '1'

        if (!indicator.style.transform) {
          indicator.style.visibility = 'hidden'

          clearTimeout(this._visibilityTimeout)
          this._visibilityTimeout = setTimeout(() => {
            indicator.style.visibility = 'visible'
            this._visibilityTimeout = null
          }, getTransitionTimeout(indicator))
        }

        if (mode === 'line-left' || mode === 'line-right') {
          indicator.style.height = `${linkRect.height}px`
          indicator.style.transform = `translate(${x + (mode === 'line-left' ? -10 : linkRect.width + 10)}px, ${y}px)`
          return
        }

        if (mode === 'line-top' || mode === 'line-bottom') {
          indicator.style.width = `${linkRect.width}px`
          indicator.style.transform = `translate(${x}px, ${y + (mode === 'line-top' ? -10 : linkRect.height + 10)}px)`
          return
        }

        const style = getComputedStyle(link)
        indicator.style.transform = `translate(${x}px, ${y}px)`
        indicator.style.width = `${linkRect.width}px`
        indicator.style.height = `${linkRect.height}px`
        indicator.style.borderRadius = style.borderRadius
      })
    }
  }
}
