import { debounce, listenWhileConnected, modelModifiers, moneyFormat } from '../utils'

export function money({
  delimiter = ',',
  thousands = '.',
  precision = 2,
  as = 'decimal',
  model = null,
  modifiers = ''
} = {}) {
  const { toValue, fromValue } = moneyFormat({ delimiter, thousands, precision, as })

  const same = (a, b) =>
    a === null || a === '' || a === undefined ? b === null || b === '' || b === undefined : Number(a) === Number(b)

  return {
    init() {
      const input = this.$el

      listenWhileConnected(this.$root, input.form, 'formdata', (event) => {
        if (input.name && !input.disabled) event.formData.set(input.name, toValue(input.value) ?? '')
      })

      if (!model || !this.$wire) return

      input.value = fromValue(this.$wire.get(model))

      this.$wire.$watch(model, (value) => {
        if (!same(toValue(input.value), value)) input.value = fromValue(value)
      })

      const { live, lazy, syncOn, commitOn, debounce: wait } = modelModifiers(modifiers)

      input.addEventListener(syncOn, () => {
        const value = toValue(input.value)

        if (!same(value, this.$wire.get(model))) this.$wire.set(model, value, false)
      })

      if (live || lazy) {
        const commit = () => this.$wire.$commit()

        input.addEventListener(commitOn ?? syncOn, commitOn ? commit : debounce(commit, wait))
      }
    }
  }
}
