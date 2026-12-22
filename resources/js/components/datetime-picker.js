const MOMENT = /^(\d{4}-\d{2}-\d{2})(?:[T ](\d{2}:\d{2}))?/

// tk:datetime-picker: joins a date picker and time pickers in "YYYY-MM-DD HH:MM" (start/end with `range`);
// `defaultTime` fills the time once a date is picked.
export function datetimePicker({ value = null, defaultTime = null, range = false } = {}) {
  return {
    // With range, date holds the date picker's "start/end".
    date: null,
    time: null,
    endTime: null,
    value,

    init() {
      this.read(this.value)

      this.$watch('value', (next) => {
        if (next !== this.compose()) this.read(next)
      })
      this.$watch('date', () => {
        if (this.date && defaultTime) {
          this.time ||= defaultTime
          if (range) this.endTime ||= defaultTime
        }

        this.value = this.compose()
      })
      this.$watch('time', () => (this.value = this.compose()))
      this.$watch('endTime', () => (this.value = this.compose()))
    },

    // "YYYY-MM-DD HH:MM", or with range "YYYY-MM-DD HH:MM/YYYY-MM-DD HH:MM"; null until the dates are picked.
    // A date without a time is at 00:00.
    compose() {
      const at = (date, time) => `${date} ${time || defaultTime || '00:00'}`

      if (!range) return this.date ? at(this.date, this.time) : null

      const [start, end] = String(this.date ?? '').split('/')

      return start && end ? `${at(start, this.time)}/${at(end, this.endTime)}` : null
    },

    read(full) {
      const [first, second] = String(full ?? '').split('/')
      const start = first?.match(MOMENT)
      const end = second?.match(MOMENT)

      if (!range) {
        this.date = start ? start[1] : null
        this.time = start ? (start[2] ?? null) : null
        return
      }

      this.date = start && end ? `${start[1]}/${end[1]}` : null
      this.time = start ? (start[2] ?? null) : null
      this.endTime = end ? (end[2] ?? null) : null
    }
  }
}
