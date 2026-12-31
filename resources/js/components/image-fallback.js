import { onLivewireMorphUpdating } from '../utils'

export function imageFallback({ fallback = null } = {}) {
  return {
    failed: false,
    _stopMorphHook: null,

    init() {
      const image = this.$refs.image

      if (!image) return

      image.addEventListener('error', () => this.fail())
      image.addEventListener('load', () => (this.failed = false))

      // Loaded before Alpine ran, its error event already fired: decode() rejects for a broken image.
      if (image.complete && image.getAttribute('src')) image.decode().catch(() => this.fail())
    },

    fail() {
      const image = this.$refs.image

      if (fallback && image.getAttribute('src') !== fallback) {
        const broken = image.getAttribute('src')

        // Left in place, srcset would keep picking the broken candidates over src.
        image.removeAttribute('srcset')
        image.removeAttribute('sizes')
        image.setAttribute('src', fallback)

        // A Livewire update sends the broken source again: keep the fallback unless the source changed.
        this._stopMorphHook ??= onLivewireMorphUpdating(({ el, toEl }) => {
          if (el !== image || toEl?.getAttribute?.('src') !== broken) return

          toEl.removeAttribute('srcset')
          toEl.removeAttribute('sizes')
          toEl.setAttribute('src', fallback)
        })

        return
      }

      this.failed = true
    },

    destroy() {
      this._stopMorphHook?.()
    }
  }
}
