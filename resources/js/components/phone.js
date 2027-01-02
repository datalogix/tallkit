import { debounce, listenWhileConnected, modelModifiers, onFormReset } from '../utils'

// Countries whose numbers keep the leading 0 after the calling code (Italy, San Marino, Vatican City).
const KEEPS_ZERO = ['it', 'sm', 'va']

export function phone({ dials = {}, mains = {}, country = 'us', value = null, model = null, modifiers = '' } = {}) {
  return {
    dials,
    mains,
    country,
    local: '',
    value,

    init() {
      const input = this.$root.querySelector('input[type=tel]')

      if (model && this.$wire) this.value = this.$wire.get(model) ?? null

      this.read(this.value)

      const initial = { country: this.country, local: this.local }

      this.$watch('value', (next) => {
        if (next !== this.compose()) this.read(next)
      })
      this.$watch('country', () => (this.value = this.compose()))
      this.$watch('local', (next) => {
        // A full number pasted or autofilled in the box picks its country instead of doubling the code.
        const text = String(next ?? '').trim()

        if (text.startsWith('+') && this.match(text.replace(/\D/g, ''))) return this.read(text)

        this.value = this.compose()
      })

      // The form sends the full number under the field's name, not the digits typed.
      listenWhileConnected(this.$root, input?.form, 'formdata', (event) => {
        if (input.name && !input.matches(':disabled')) event.formData.set(input.name, this.value ?? '')
      })

      onFormReset(this.$root, input?.form, () => {
        this.country = initial.country
        this.local = initial.local
      })

      if (model && this.$wire) this.bindWire(model)
    },

    bindWire(model) {
      const root = this.$root
      const { live, lazy, syncOn, commitOn, debounce: wait } = modelModifiers(modifiers)

      this.$wire.$watch(model, (next) => {
        if ((next ?? null) !== (this.value ?? null)) this.value = next ?? null
      })

      // The select and the box both count: blur is when the focus leaves the whole field.
      const on = (type, handler) =>
        type === 'blur'
          ? root.addEventListener('focusout', (event) => root.contains(event.relatedTarget) || handler())
          : root.addEventListener(type, handler)

      // After the watchers, which compose the number from what was typed or picked.
      const sync = () =>
        this.$nextTick(() => {
          if ((this.value ?? null) !== (this.$wire.get(model) ?? null)) this.$wire.set(model, this.value ?? null, false)
        })

      on(syncOn, sync)

      if (live || lazy) {
        const commit = () => this.$nextTick(() => this.$wire.$commit())

        on(commitOn ?? syncOn, commitOn ? commit : debounce(commit, wait))
      }
    },

    label() {
      const code = this.country ?? ''
      const flag =
        code.length === 2
          ? String.fromCodePoint(...[...code.toUpperCase()].map((c) => 0x1f1e6 + c.charCodeAt(0) - 65))
          : ''

      return `${flag} +${this.dials[code] ?? ''}`
    },

    compose() {
      const digits = String(this.local ?? '').replace(/\D/g, '')

      if (!digits || !this.dials[this.country]) return null

      return `+${this.dials[this.country]}${KEEPS_ZERO.includes(this.country) ? digits : digits.replace(/^0+/, '')}`
    },

    // Same order as TALLKit::phoneCountry(): the current country, the longest code, the main country of a shared one.
    match(digits) {
      if (this.dials[this.country] && digits.startsWith(this.dials[this.country])) return this.country

      const found = Object.keys(this.dials).filter((code) => digits.startsWith(this.dials[code]))

      if (!found.length) return null

      const longest = Math.max(...found.map((code) => this.dials[code].length))
      const best = found.filter((code) => this.dials[code].length === longest)
      const main = this.mains[this.dials[best[0]]]

      return best.includes(main) ? main : best[0]
    },

    read(full) {
      const text = String(full ?? '').trim()

      if (!text) {
        this.local = ''
        return
      }

      const digits = text.replace(/\D/g, '')

      if (!text.startsWith('+')) {
        this.local = digits
        return
      }

      const match = this.match(digits)

      if (match) this.country = match
      this.local = match ? digits.slice(this.dials[match].length) : digits
    }
  }
}
