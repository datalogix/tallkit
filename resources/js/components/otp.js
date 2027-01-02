import { bind, setFieldValue, hasLivewire, focusOnLabelClick, emit, onFormReset, format } from '../utils'
import { bindableField } from '../mixins/bindable-field'

export function otp(submit, digitLabel = 'Digit :n of :total') {
  const _bindableField = bindableField({
    key: 'otp-field',
    deserialize(raw) {
      return raw || ''
    }
  })

  return {
    ..._bindableField,

    value: '',
    inputs: [],
    _syncing: false,
    _submitted: null,
    _stopLabelFocus: null,

    init() {
      this.inputs = Array.from(this.$root.querySelectorAll('input[data-charset]'))

      _bindableField.init.call(this)

      onFormReset(this.$root, this.field?.form, () => this.syncFromModel())

      this.$nextTick(() => {
        this.syncFromModel()
        this.updateModel(false)
      })

      this.$watch('value', (val) => {
        if (val === this.boxesValue()) return

        this.syncFromModel(val)
        this.updateModel(false)
      })

      this.inputs.forEach((input, index) => {
        if (!input.hasAttribute('aria-label')) {
          input.setAttribute('aria-label', format(digitLabel, { n: index + 1, total: this.inputs.length }))
        }

        bind(input, this.bindings(input, index, this.inputs))
      })

      if (this.inputs.length && !this.inputs.some((input) => input.autocomplete === 'one-time-code')) {
        this.inputs[0].autocomplete = 'one-time-code'
        this.inputs[0].maxLength = this.inputs.length
      }

      this._stopLabelFocus = focusOnLabelClick(this.$root, () => this.inputs[0]?.focus())
    },

    destroy() {
      this._stopLabelFocus?.()
    },

    emitOnBox(name, detail, box = this.inputs[0]) {
      emit(box, name, detail)
    },

    bindings(input, index, inputs) {
      return {
        ['@focus']: (e) => this.handleFocus(input, index, inputs, e),
        ['@blur']: () => this.emitOnBox('blurred', { input, index }, input),
        ['@paste.prevent']: (e) => this.handlePaste(e, index, inputs),
        ['@input']: () => this.handleInput(input, index, inputs),
        ['@keydown']: (e) => this.handleKeydown(e, input, index, inputs),
        ['@keydown.arrow-left.prevent']: () => inputs[index - 1]?.select(),
        ['@keydown.arrow-right.prevent']: () => inputs[index + 1]?.select(),
        ['@keydown.backspace.prevent']: () => this.handleBackspace(input, index, inputs)
      }
    },

    handleFocus(input, index, inputs, event = null) {
      if (input.value || inputs.includes(event?.relatedTarget)) {
        input.select()
        this.emitOnBox('focused', { input, index }, input)
        return
      }

      const firstEmpty = inputs.find((i) => !i.value)
      firstEmpty?.select()

      this.emitOnBox(
        'focused',
        {
          input: firstEmpty || input,
          index: inputs.indexOf(firstEmpty || input)
        },
        firstEmpty || input
      )
    },

    handlePaste(e, index, inputs) {
      const pasted = e.clipboardData?.getData('text') ?? ''

      this._syncing = true
      try {
        spreadValue(pasted, filterValue(pasted, inputs[0]?.dataset.charset).length >= inputs.length ? 0 : index, inputs)
      } finally {
        this._syncing = false
      }

      this.updateModel()

      this.emitOnBox('pasted', { pasted, index })
    },

    handleInput(input, index, inputs) {
      if (this._syncing) return

      const charset = input.dataset.charset
      const filtered = filterValue(input.value, charset)

      if (filtered.length > 1) {
        spreadValue(filtered, index, inputs)
      } else {
        input.value = filtered
        if (filtered) inputs[index + 1]?.focus()
      }

      this.updateModel()
    },

    handleKeydown(e, input, _index, _inputs) {
      if (e.ctrlKey || e.metaKey || e.altKey) return

      const charset = input.dataset.charset

      if (!isValidKey(e.key, charset)) {
        e.preventDefault()
      }
    },

    handleBackspace(input, index, inputs) {
      if (input.value) {
        this._syncing = true
        setFieldValue(input, '')
        this._syncing = false
        this.updateModel()
      } else {
        inputs[index - 1]?.select()
      }
    },

    syncFromModel(val) {
      val ??= this.value

      const chars = String(val ?? '')
        .padEnd(this.inputs.length)
        .split('')

      this._syncing = true
      try {
        this.inputs.forEach((input, i) => {
          const charset = input.dataset.charset
          setFieldValue(input, filterValue(chars[i] ?? '', charset))
        })
      } finally {
        this._syncing = false
      }
    },

    boxesValue() {
      return this.inputs.map((i) => i.value || '').join('')
    },

    updateModel(byUser = true) {
      const values = this.inputs.map((i) => i.value || '')
      this.value = values.join('')

      const filled = values.filter(Boolean).length

      if (!byUser) {
        if (filled < this.inputs.length) this._submitted = null

        return
      }

      this.emitOnBox('changed', { value: this.value })

      if (filled === this.inputs.length) {
        this.emitOnBox('completed', { value: this.value })

        if (this.value !== this._submitted) {
          this._submitted = this.value

          if (submit === 'auto') {
            // The value's watcher writes the hidden field after this tick: the form would post the code without its last character.
            if (this.field && this.field.value !== this.value) setFieldValue(this.field, this.value)

            this.$root.closest('form')?.requestSubmit()
          } else if (submit && hasLivewire()) {
            window.Livewire.dispatch(submit, this.value)
          }
        }
      } else {
        this._submitted = null

        this.emitOnBox('incomplete', { value: this.value })
      }

      if (filled === 0) {
        this.emitOnBox('cleared', {})
      }
    }
  }
}

function filterValue(value, charset = 'numeric') {
  const map = {
    numeric: /[0-9]/g,
    alpha: /[A-Z]/g,
    alphanumeric: /[A-Z0-9]/g
  }

  return (value.toUpperCase().match(map[charset]) || []).join('')
}

function isValidKey(key, charset) {
  const control = ['Backspace', 'Delete', 'Tab', 'ArrowLeft', 'ArrowRight', 'Home', 'End', 'Enter', 'Escape']

  if (control.includes(key)) return true

  return filterValue(key, charset).length > 0
}

function spreadValue(value, start, inputs) {
  const chars = value.split('')
  let box = start

  for (const char of chars) {
    const input = inputs[box]
    if (!input) break

    const filtered = filterValue(char, input.dataset.charset)
    if (!filtered) continue

    setFieldValue(input, filtered)
    box++
  }

  inputs[Math.min(box, inputs.length - 1)]?.focus()
}
