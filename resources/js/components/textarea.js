import { bind, clamp, onFormReset, onLivewireCommit, toNumber } from '../utils'

// tk:textarea: grows with its text from `rows` up to maxRows, and with `counter` keeps the length of the text.
export function textarea({ maxRows = null, counter = null, length = 0 } = {}) {
  return {
    length,

    init() {
      const el = this.$el.querySelector('textarea')
      const minRows = toNumber(el.getAttribute('rows'))
      const autoRows = minRows && minRows > 0 && maxRows && maxRows > minRows

      const sync = () => {
        if (counter) {
          this.length = el.value.length
        }

        if (autoRows) {
          this.resizeRows(el, minRows, maxRows)
        }
      }

      sync()

      bind(el, {
        ['@input']: sync
      })

      onFormReset(this.$root, el.form, sync)

      if (autoRows) {
        let width = 0

        this._resize = new ResizeObserver(([entry]) => {
          if (entry.contentRect.width === width) return

          width = entry.contentRect.width
          this.resizeRows(el, minRows, maxRows)
        })
        this._resize.observe(el)
      }

      this.$nextTick(() => {
        if (!el._x_model) return

        this._modelEffect = window.Alpine.effect(() => {
          el._x_model.get()
          this.$nextTick(sync)
        })
      })

      this._stopCommits = onLivewireCommit(({ component, succeed }) => {
        if (!component?.el?.contains(el)) return

        succeed(() => this.$nextTick(sync))
      })
    },

    destroy() {
      this._stopCommits?.()
      this._resize?.disconnect()

      if (this._modelEffect) window.Alpine.release(this._modelEffect)
    },

    resizeRows(el, minRows, maxRows) {
      el.rows = minRows

      const style = getComputedStyle(el)
      const padding = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom)
      const lineHeight = toNumber(style.lineHeight) || toNumber(style.fontSize, 0) * 1.2 || 16
      const rows = Math.round((el.scrollHeight - padding) / lineHeight)

      el.rows = clamp(rows, minRows, maxRows)
    }
  }
}
