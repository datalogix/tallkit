import { readTextPrefix } from '../utils'

export function filePreview({ url = null, text = false, maxBytes = 102400 } = {}) {
  return {
    text: null,
    truncated: false,
    failed: false,
    _abort: null,
    _observer: null,

    init() {
      if (!text) return

      // Fetched when it comes near the view, as the image and the frame are with loading="lazy".
      this._observer = new IntersectionObserver(
        ([entry]) => {
          if (!entry.isIntersecting) return

          this._observer.disconnect()
          this.load()
        },
        { rootMargin: '200px' }
      )
      this._observer.observe(this.$el)
    },

    async load() {
      this._abort = new AbortController()

      try {
        const response = await fetch(url, { signal: this._abort.signal })

        if (!response.ok) throw new Error(response.statusText)

        const { text, truncated } = await readTextPrefix(response, maxBytes)

        this.text = text
        this.truncated = truncated
      } catch {
        if (!this._abort?.signal.aborted) this.failed = true
      }
    },

    destroy() {
      this._observer?.disconnect()
      this._abort?.abort()
    }
  }
}
