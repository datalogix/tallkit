import { dataKey, formatElapsed, toNumber } from '../utils'

// The time since a moment, as 01:23:45, ticking every second. The server renders the seconds since the start
// (negative before it); the browser turns them into a start on its own clock, so a skewed clock stays out of it.
// A Livewire update that renders them again keeps that start, unless `value` changed (a timer restarted).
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
