import { dataKey, formatElapsed } from '../utils'

// The time since a moment, as 01:23:45, ticking every second. The server renders the seconds and the moment it
// rendered them; counting from there with the browser's own clock keeps a skewed clock out of it, and a Livewire
// update that renders them again (a timer restarted) is picked up on the next tick.
export function timeElapsed() {
  return {
    _rendered: null,
    _seconds: 0,
    _since: 0,
    _interval: null,

    init() {
      this.tick()
      this._interval = setInterval(() => this.tick(), 1000)
    },

    tick() {
      const rendered = this.$el.getAttribute(dataKey('time-rendered'))

      // An update that set `end` renders the still time without these attributes: stop counting.
      if (rendered === null) return this.destroy()

      if (rendered !== this._rendered) {
        this._rendered = rendered
        this._seconds = Number(this.$el.getAttribute(dataKey('time-elapsed'))) || 0
        this._since = Date.now()
      }

      this.$el.textContent = formatElapsed(this._seconds + Math.floor((Date.now() - this._since) / 1000))
    },

    destroy() {
      clearInterval(this._interval)
    }
  }
}
