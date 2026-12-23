import { dataKey, formatElapsed, toNumber } from '../utils'

export function timeElapsed() {
  return {
    _value: null,
    _start: 0,
    _interval: null,

    init() {
      this.tick()
      this._interval = setInterval(() => this.tick(), 1000)
    },

    tick() {
      const seconds = this.$el.getAttribute(dataKey('time-elapsed'))

      // An update that set `end` renders the still time without this attribute: stop counting.
      if (seconds === null) return this.destroy()

      const value = this.$el.getAttribute('datetime')

      if (value !== this._value) {
        this._value = value
        this._start = Date.now() - toNumber(seconds, 0) * 1000
      }

      this.$el.textContent = formatElapsed(Math.floor((Date.now() - this._start) / 1000))
    },

    destroy() {
      clearInterval(this._interval)
    }
  }
}
