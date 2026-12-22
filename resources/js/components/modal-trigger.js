import { bind, bindShortcut, eventName } from '../utils'

// tk:modal.trigger: opens the modals named `name` on click or on the `shortcut` keys, unless its button is disabled.
export function modalTrigger({ name = null, shortcut = null } = {}) {
  return {
    init() {
      bind(this.$el, {
        ['@click']() {
          this.show()
        }
      })

      if (shortcut) {
        bindShortcut(this.$el, shortcut, () => this.show())
      }
    },

    show() {
      if (this.$root.querySelector('button:disabled, [aria-disabled="true"]')) {
        return false
      }

      this.$dispatch(eventName('modal-show'), { name })
    }
  }
}
