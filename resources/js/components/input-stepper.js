import {
  clamp,
  findFieldInput,
  listenWhileConnected,
  onFormReset,
  onLivewireCommit,
  queryData,
  stepNumber,
  toNumber
} from '../utils'

const REPEAT_DELAY = 400
const REPEAT_INTERVAL = 60
const KEYS = { ArrowUp: 1, ArrowDown: -1, PageUp: 10, PageDown: -10 }

export function inputStepper() {
  return {
    input: null,
    sync: null,
    stop: null,
    _stops: null,
    _timer: null,

    destroy() {
      this.stop?.()
      this._stops?.forEach((stop) => stop())
    },

    init() {
      const root = this.$el
      const input = findFieldInput(root)

      if (!input) return

      const buttons = { [-1]: queryData(root, 'input-decrease'), [1]: queryData(root, 'input-increase') }
      this._stops = []
      const listen = (target, type, handler, options) =>
        this._stops.push(listenWhileConnected(root, target, type, handler, options))
      let pressed = false
      let held = false

      this.input = input
      this.sync = () => {
        const value = toNumber(input.value)
        const locked = input.disabled || input.readOnly

        buttons[-1].disabled = locked || (value !== null && value <= toNumber(input.min, -Infinity))
        buttons[1].disabled = locked || (value !== null && value >= toNumber(input.max, Infinity))
      }
      this.stop = () => {
        clearTimeout(this._timer)
        this._timer = null

        if (held) input.dispatchEvent(new Event('change', { bubbles: true }))

        held = false
      }

      Object.entries(buttons).forEach(([direction, button]) => {
        // The input keeps the focus, so a phone doesn't open its keyboard on each tap.
        listen(button, 'mousedown', (event) => event.preventDefault())

        listen(button, 'pointerdown', (event) => {
          if (event.button !== 0) return

          pressed = true
          this.stop()

          const repeat = () => {
            held = this.step(Number(direction), 1, false) || held
            this._timer = held ? setTimeout(repeat, REPEAT_INTERVAL) : null
          }

          held = this.step(Number(direction), 1, false)
          this._timer = setTimeout(repeat, REPEAT_DELAY)
        })

        // A click without a pointer press comes from a screen reader or a keyboard.
        listen(button, 'click', () => {
          if (!pressed) this.step(Number(direction))

          pressed = false
        })
      })

      listen(window, 'pointerup', () => this.stop())
      listen(window, 'pointercancel', () => this.stop())
      listen(window, 'blur', () => this.stop())
      // x-model, a Livewire morph or a script set the value without an input event: the buttons follow it.
      const value = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')
      const sync = this.sync

      Object.defineProperty(input, 'value', {
        configurable: true,
        get() {
          return value.get.call(this)
        },
        set(next) {
          value.set.call(this, next)
          sync()
        }
      })
      // stepUp(), stepDown() and valueAsNumber set the value without going through the setter above.
      ;['stepUp', 'stepDown'].forEach((name) => {
        input[name] = function (...args) {
          HTMLInputElement.prototype[name].apply(this, args)
          sync()
        }
      })

      const number = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'valueAsNumber')

      Object.defineProperty(input, 'valueAsNumber', {
        configurable: true,
        get() {
          return number.get.call(this)
        },
        set(next) {
          number.set.call(this, next)
          sync()
        }
      })
      this._stops.push(() => {
        delete input.value
        delete input.valueAsNumber
        delete input.stepUp
        delete input.stepDown
      })
      this._stops.push(onFormReset(root, input.form, sync))

      listen(root, 'pointerenter', this.sync)
      listen(input, 'input', this.sync)
      listen(input, 'change', this.sync)

      listen(input, 'keydown', (event) => {
        const amount = KEYS[event.key]

        if (!amount || event.altKey || event.ctrlKey || event.metaKey) return

        event.preventDefault()
        this.step(Math.sign(amount), Math.abs(amount) * (event.shiftKey && Math.abs(amount) === 1 ? 10 : 1))
      })

      // In the capture phase on the input's parent, before Livewire's and Alpine's listeners on the input: the change
      // goes on with the clamped value, so wire:model.change, .blur, .live and x-model all get it.
      const clampOnLeave = (event) => {
        const value = toNumber(input.value)

        if (event.target !== input || value === null || input.readOnly) return

        const clamped = clamp(value, toNumber(input.min, -Infinity), toNumber(input.max, Infinity))

        if (clamped !== value) this.write(clamped, event.type === 'blur')
      }

      listen(input.parentElement, 'change', clampOnLeave, { capture: true })
      listen(input.parentElement, 'blur', clampOnLeave, { capture: true })

      this._stops.push(
        onLivewireCommit(({ component, succeed }) => {
          if (component?.el?.contains(input)) succeed(() => this.$nextTick(this.sync))
        })
      )

      this.sync()
    },

    step(direction, times = 1, change = true) {
      const input = this.input

      if (!input || input.disabled || input.readOnly) return false

      const next = stepNumber(input.value, { step: input.step, min: input.min, max: input.max, direction, times })

      if (String(next) === input.value) return false

      this.write(next, change)

      return true
    },

    write(value, change) {
      this.input.value = String(value)
      this.input.dispatchEvent(new Event('input', { bubbles: true }))

      if (change) this.input.dispatchEvent(new Event('change', { bubbles: true }))
    }
  }
}
