import { bind, isRtl } from '../utils'

// tk:appearance.selector: its [data-mode] buttons are a radio group over $tallkit.appearance, moved with the arrows.
export function appearanceSelector() {
  return {
    init() {
      bind(this.$root, {
        ['@keydown.right.prevent.stop']: () => this.move(isRtl(this.$root) ? -1 : 1),
        ['@keydown.down.prevent.stop']: () => this.move(1),
        ['@keydown.left.prevent.stop']: () => this.move(isRtl(this.$root) ? 1 : -1),
        ['@keydown.up.prevent.stop']: () => this.move(-1)
      })

      bind(this.$root.querySelectorAll('[data-mode]'), (button) => {
        const mode = button.dataset.mode

        return {
          ['@click']: () => this.$tallkit.appearance.apply(mode),
          [':aria-checked']: () => this.$tallkit.appearance.mode === mode,
          [':tabindex']: () => (this.$tallkit.appearance.mode === mode ? 0 : -1)
        }
      })
    },

    move(step) {
      const buttons = [...this.$root.querySelectorAll('[data-mode]')]

      if (!buttons.length) return

      const current = buttons.findIndex((button) => button.dataset.mode === this.$tallkit.appearance.mode)
      const next = buttons[(current + step + buttons.length) % buttons.length]

      this.$tallkit.appearance.apply(next.dataset.mode)
      this.$nextTick(() => next.focus())
    }
  }
}
