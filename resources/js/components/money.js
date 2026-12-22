import { debounce, listenWhileConnected, moneyFormat } from '../utils'

// tk:money: masks the input as the currency writes it and sends the plain number (or cents, as 'cents') in the
// form data and to the `model` Livewire property.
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

      const mods = String(modifiers).split('.').filter(Boolean)
      const liveAt = mods.indexOf('live')
      const lazy = liveAt === -1 && mods.includes('lazy')
      const local = liveAt === -1 ? mods : mods.slice(0, liveAt)
      const network = liveAt === -1 ? (lazy ? ['change'] : []) : mods.slice(liveAt + 1)
      const syncOn = local.includes('blur')
        ? 'blur'
        : local.includes('change') || local.includes('lazy')
          ? 'change'
          : 'input'
      const commitOn = network.includes('blur') ? 'blur' : network.includes('change') ? 'change' : null
      const wait = Number(/^(\d+)ms$/.exec(network[network.indexOf('debounce') + 1] ?? '')?.[1] ?? 150)

      input.addEventListener(syncOn, () => {
        const value = toValue(input.value)

        if (!same(value, this.$wire.get(model))) this.$wire.set(model, value, false)
      })

      if (liveAt !== -1 || lazy) {
        const commit = () => this.$wire.$commit()

        input.addEventListener(commitOn ?? syncOn, commitOn ? commit : debounce(commit, wait))
      }
    }
  }
}
