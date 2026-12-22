import { bind, emit, listenWhileConnected, onFormReset, onLivewireCommit, queryData } from '../utils'

const BRANDS = [
  [
    'elo',
    /^(4011(78|79)|43(1274|8935)|45(1416|7393|763[12])|50(4175|6699|67[0-7]\d|9000)|627780|63(6297|6368)|650(03[^4]|04\d|05[01]|4(0[5-9]|3\d|8[5-9]|9\d)|5([0-2]\d|3[0-8])|9([2-6]\d|7[0-8])|541|700|720|901)|651652|655000|655021)/
  ],
  ['hipercard', /^(606282|3841[046]0)/],
  ['americanexpress', /^3[47]/],
  ['diners', /^3(0[0-5]|[68])/],
  ['jcb', /^35(2[89]|[3-8])/],
  ['discover', /^(6011|65|64[4-9]|622(12[6-9]|1[3-9]\d|[2-8]\d\d|9[01]\d|92[0-5]))/],
  ['unionpay', /^62/],
  ['maestro', /^(5018|5020|5038|5893|6304|6759|676[1-3])/],
  ['mastercard', /^(5[1-5]|2(2[2-9]|[3-6]|7[01]|720))/],
  ['visa', /^4/]
]

const GROUPS = {
  americanexpress: [4, 6, 5],
  diners: [4, 6, 4],
  default: [4, 4, 4, 4]
}

const FIELDS = {
  number: 'cc-number',
  holderName: 'cc-name',
  expirationDate: 'cc-exp',
  cvv: 'cc-csc'
}

function detectCardBrand(number) {
  const digits = String(number ?? '').replace(/\D/g, '')

  return BRANDS.find(([, pattern]) => pattern.test(digits))?.[0] ?? null
}

function autocompleteField(container, token) {
  return container?.querySelector(`[autocomplete~="${token}"]`) ?? null
}

// tk:credit-card: the card picture follows the fields found by autocomplete (cc-number, cc-name, cc-exp, cc-csc),
// detects the brand from the number, and flips to the back while the CVV has focus (emits `flipped`).
export function creditCard({ brands = {}, ...options } = {}) {
  return {
    brands,
    back: Boolean(options?.back),
    type: options?.type ?? null,
    values: {
      holderName: options?.holderName ?? null,
      number: options?.number ?? null,
      expirationDate: options?.expirationDate ?? null,
      cvv: options?.cvv ?? null
    },
    _container: null,
    _stopCommits: null,
    _width: 0,
    _resizeObserver: null,

    init() {
      const label = this.$root.getAttribute('aria-label')

      bind(this.$root, {
        ['@click']() {
          this.flip()
        },
        [':data-flipped']() {
          return this.back ? '' : null
        },
        [':aria-label']() {
          return [label, this.brandOptions().label].filter(Boolean).join(' ')
        }
      })

      bind(queryData(this.$root, 'credit-card-flip'), {
        [':aria-pressed']() {
          return String(this.back)
        }
      })

      // A hidden card measures its texts as 0 wide: measure again once it has a size.
      this._resizeObserver = new ResizeObserver(([entry]) => (this._width = entry.contentRect.width))
      this._resizeObserver.observe(this.$root)

      this.connectFields()
    },

    destroy() {
      this._stopCommits?.()
      this._resizeObserver?.disconnect()
    },

    connectFields() {
      const target = options?.for
      this._container = target
        ? (document.getElementById(target) ??
          (() => {
            try {
              return document.querySelector(target)
            } catch {
              return null
            }
          })())
        : this.$root.closest('form')

      if (!this._container) return

      this.readFields()

      const read = (e) => {
        if (this.fieldKey(e.target)) this.readFields()
      }

      listenWhileConnected(this.$root, this._container, 'input', read)
      listenWhileConnected(this.$root, this._container, 'change', read)
      listenWhileConnected(this.$root, this._container, 'focusin', (e) => {
        const key = this.fieldKey(e.target)
        if (key) this.flip(key === 'cvv')
      })

      onFormReset(this.$root, this._container.closest('form') ?? this._container.querySelector('form'), () =>
        this.readFields()
      )

      this._stopCommits = onLivewireCommit(({ succeed }) => succeed(() => this.$nextTick(() => this.readFields())))
    },

    fieldKey(el) {
      if (!el?.getAttribute) return null

      const tokens = (el.getAttribute('autocomplete') ?? '').split(/\s+/)

      if (tokens.includes('cc-exp-month') || tokens.includes('cc-exp-year')) return 'expirationDate'

      return Object.keys(FIELDS).find((key) => tokens.includes(FIELDS[key])) ?? null
    },

    readFields() {
      const container = this._container

      for (const [key, token] of Object.entries(FIELDS)) {
        const field = autocompleteField(container, token)
        if (field) this.values[key] = field.value || null
      }

      const month = autocompleteField(container, 'cc-exp-month')
      const year = autocompleteField(container, 'cc-exp-year')

      if (month || year) {
        this.values.expirationDate =
          month?.value || year?.value ? `${month?.value || 'MM'}/${year?.value || 'YYYY'}` : null
      }
    },

    brand() {
      if (this.type) return this.brands[this.type] ? this.type : 'unknown'

      return detectCardBrand(this.values.number) ?? 'unknown'
    },

    brandOptions() {
      return this.brands[this.brand()] ?? this.brands.unknown
    },

    displayNumber() {
      const groups = GROUPS[this.brand()] ?? GROUPS.default
      const number = String(this.values.number ?? '')

      if (!number) return groups.map((size) => '0'.repeat(size)).join(' ')
      if (/[^\d\s]/.test(number)) return number

      const digits = number.replace(/\D/g, '').slice(0, 19)
      const parts = []
      let start = 0

      for (const size of groups) {
        if (start >= digits.length) break
        parts.push(digits.slice(start, start + size))
        start += size
      }

      if (start < digits.length) parts.push(digits.slice(start))

      return parts.join(' ')
    },

    fit(el, max, value, truncate = false) {
      if (!this._width) return

      this.$nextTick(() => {
        el.removeAttribute('textLength')
        el.removeAttribute('lengthAdjust')

        if (el.getComputedTextLength() <= max) return

        if (truncate) {
          const text = el.textContent.trim()

          for (let end = text.length - 1; end > 0 && el.getComputedTextLength() > max; end--) {
            el.textContent = `${text.slice(0, end).trimEnd()}…`
          }

          return
        }

        el.setAttribute('textLength', max)
        el.setAttribute('lengthAdjust', 'spacingAndGlyphs')
      })
    },

    update(values = {}) {
      const { back, type, ...rest } = values

      if (type !== undefined) this.type = type

      for (const key of Object.keys(rest)) {
        if (key in this.values) this.values[key] = rest[key]
      }

      if (back !== undefined) this.flip(Boolean(back))
    },

    flip(back = !this.back) {
      if (this.back === back) return

      this.back = back
      emit(this.$root, 'flipped', { back })
    }
  }
}
