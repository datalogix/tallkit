import { dataKey, onLivewireMorphed } from '../utils'

// tk:range: marks the field invalid with `message` while the minimum is above the maximum, checked again after a
// Livewire update.
export function range({ message = '' } = {}) {
  return {
    invalid: false,
    message,
    stopMorphed: null,

    init() {
      this.$root.addEventListener('input', () => this.check())
      // A Livewire update sets the values without an input event, and drops the marks the server doesn't render.
      this.stopMorphed = onLivewireMorphed(({ component }) => {
        // The bound values are written after the morph: check on the next tick.
        if (component?.el?.contains(this.$root)) this.$nextTick(() => this.check())
      })
      this.check()
    },

    destroy() {
      this.stopMorphed?.()
    },

    // Only number, date and time inputs: tk:money keeps its amount in its own script, so its range is left to the
    // server. A date or time value is ISO (2026-01-31, 13:45), so comparing it as text compares it in time.
    check() {
      const [from, to] = this.$root.querySelectorAll(
        'input:is([type=number],[type=date],[type=datetime-local],[type=time],[type=month],[type=week])'
      )

      if (!from || !to) return

      const isGreater = from.type === 'number' ? Number(from.value) > Number(to.value) : from.value > to.value

      this.invalid = from.value !== '' && to.value !== '' && isGreater
      to.setCustomValidity(this.invalid ? message : '')

      for (const input of [from, to]) {
        // A server error stays: only the mark this check set is taken away.
        if (this.invalid) {
          input.setAttribute('aria-invalid', 'true')
          input.setAttribute('data-invalid', '')
        } else if (input.hasAttribute(dataKey('range-invalid'))) {
          input.removeAttribute('aria-invalid')
          input.removeAttribute('data-invalid')
        }

        input.toggleAttribute(dataKey('range-invalid'), this.invalid)
      }
    }
  }
}
