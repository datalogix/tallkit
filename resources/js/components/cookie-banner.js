import { consent } from '../consent'
import { isRendered, startTimeout } from '../utils'

export function cookieBanner() {
  return {
    open: consent.state() === null,
    opener: null,

    show() {
      this.opener = document.activeElement
      this.open = true
      this.$nextTick(() => this.$root.querySelector('button')?.focus())
    },

    close() {
      const opener = this.opener
      const restore = () => this.restoreFocus(opener)

      this.open = false
      this.opener = null

      if (this.$root.contains(document.activeElement) || document.activeElement === document.body) {
        restore()
        return
      }

      // The preferences dialog gives the focus back to its trigger in the banner, which is going away.
      this.$root.addEventListener('focusin', restore, { once: true })
      startTimeout(() => this.$root.removeEventListener('focusin', restore), 1000)
    },

    // On the first show nothing was focused yet: the main content takes the focus instead of the page.
    restoreFocus(opener) {
      if (opener && opener !== document.body && opener.isConnected && isRendered(opener)) {
        opener.focus({ preventScroll: true })
        return
      }

      const main = document.querySelector('main, [role="main"]')

      if (!main) return

      if (!main.hasAttribute('tabindex')) main.setAttribute('tabindex', '-1')

      main.focus({ preventScroll: true })
    }
  }
}
