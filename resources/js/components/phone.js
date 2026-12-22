import { listenWhileConnected } from '../utils'

// Countries whose numbers keep the leading 0 after the calling code (Italy, San Marino, Vatican City).
const KEEPS_ZERO = ['it', 'sm', 'va']

// tk:phone: a country select and a local number joined as "+<dial><number>" in `value`; `dials` maps a country to
// its dial code. A value that comes back starting with + is split again.
export function phone({ dials = {}, country = 'us', value = null } = {}) {
  return {
    dials,
    country,
    local: '',
    value,

    init() {
      const input = this.$root.querySelector('input[type=tel]')

      // Old input after a failed submit comes back as the full number.
      if (!this.value && input?.value.trim().startsWith('+')) this.value = input.value.trim()

      this.read(this.value)

      this.$watch('value', (next) => {
        if (next !== this.compose()) this.read(next)
      })
      this.$watch('country', () => (this.value = this.compose()))
      this.$watch('local', () => (this.value = this.compose()))

      // The form sends the full number under the field's name, not the digits typed.
      listenWhileConnected(this.$root, input?.form, 'formdata', (event) => {
        if (input.name && !input.matches(':disabled')) event.formData.set(input.name, this.value ?? '')
      })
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

      // The current country first (+1 and +44 are shared), then the longest calling code that matches.
      const codes = Object.keys(this.dials)
      const match =
        (digits.startsWith(this.dials[this.country]) && this.country) ||
        codes
          .filter((code) => digits.startsWith(this.dials[code]))
          .sort((a, b) => this.dials[b].length - this.dials[a].length)[0]

      if (match) this.country = match
      this.local = match ? digits.slice(this.dials[match].length) : digits
    }
  }
}
