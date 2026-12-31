import { dataKey, everySecond, formatRelativeTime, relativeTimeParts, toNumber } from '../utils'

export function timeRelative() {
  return {
    _seconds: null,
    _start: 0,
    _shown: null,
    _stop: null,

    init() {
      this.tick()
      this._stop = everySecond(() => this.tick())
    },

    tick() {
      const seconds = this.$el.getAttribute(dataKey('time-relative'))

      if (seconds === null) return this.destroy()

      // A render (the first one, or a Livewire update) brings the server's text: keep it until the unit moves.
      if (seconds !== this._seconds) {
        this._seconds = seconds
        this._start = Date.now() - toNumber(seconds, 0) * 1000
        this._shown = null
      }

      const elapsed = (Date.now() - this._start) / 1000
      const { unit, value } = relativeTimeParts(elapsed)
      const key = `${value} ${unit}`

      if (this._shown === null) {
        this._shown = key
      } else if (key !== this._shown) {
        this._shown = key
        this.$el.textContent = formatRelativeTime(elapsed)
      }
    },

    destroy() {
      this._stop?.()
      this._stop = null
    }
  }
}
