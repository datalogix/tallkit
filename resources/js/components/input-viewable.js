import { bind, emit, findFieldInput, keepAttributesOnMorph, listenWhileConnected } from '../utils'

// The show/hide button of a viewable tk:input: switches the input between text and its own type (password).
export function inputViewable() {
  return {
    viewed: false,
    inputObserver: null,
    originalType: 'password',

    init() {
      const input = findFieldInput(this.$el)

      if (!input) {
        return
      }

      if (input.type) {
        this.originalType = input.type
      }

      input.setAttribute('type', this.originalType)

      bind(this.$el, {
        ['@click']() {
          this.viewed = !this.viewed
          input.setAttribute('type', this.viewed ? 'text' : this.originalType)
          emit(input, 'viewed', { viewed: this.viewed }, { bubbles: true })
        }
      })

      listenWhileConnected(this.$root, input.form, 'submit', () => {
        this.viewed = false
        input.setAttribute('type', this.originalType)
      })

      this.inputObserver = new MutationObserver(() => {
        this.viewed = input.getAttribute('type') !== 'password'
      })

      this.inputObserver.observe(input, {
        attributes: true,
        attributeFilter: ['type']
      })

      this._stopMorphHook = keepAttributesOnMorph((el) => el === input, ['type'])
    },

    destroy() {
      this.inputObserver?.disconnect()
      this._stopMorphHook?.()
    }
  }
}
