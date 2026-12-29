import { announce, dataKey, dataSelector, emit, format } from '../utils'
import { bindableField } from '../mixins/bindable-field'

export function sortableList({ texts = {} } = {}) {
  const _bindableField = bindableField({
    key: 'sortable-field',
    serialize() {
      return (this.value ?? []).join(',')
    },
    deserialize(raw) {
      if (Array.isArray(raw)) return raw.map(String)

      return raw ? String(raw).split(',').filter(Boolean) : []
    },
    toWire() {
      return [...(this.value ?? [])]
    }
  })

  return {
    ..._bindableField,

    value: [],
    grabbed: null,
    _origin: null,
    _moving: false,

    init() {
      _bindableField.init.call(this)

      this.$root.addEventListener('keydown', (event) => this.onKeydown(event))
      this.$root.addEventListener('focusout', (event) => {
        if (this._moving || !this.grabbed || this.grabbed.contains(event.relatedTarget)) return

        this.drop()
      })
    },

    rows() {
      return Array.from(this.$root.querySelectorAll(`:scope > ${dataSelector('sortable-item')}`))
    },

    order() {
      return this.rows().map((row) => row.getAttribute(dataKey('sortable-item')))
    },

    handle(row) {
      return row.querySelector(dataSelector('sortable-handle'))
    },

    label(row) {
      return row.getAttribute(dataKey('sortable-name')) || row.getAttribute(dataKey('sortable-item'))
    },

    say(text, row) {
      const rows = this.rows()

      announce(format(text, { name: this.label(row), position: rows.indexOf(row) + 1, total: rows.length }))
    },

    // Called by x-sort after a drag: Sortable already moved the row.
    sorted(key) {
      this.commit(this.rows().find((row) => row.getAttribute(dataKey('sortable-item')) === String(key)))
    },

    commit(row) {
      if (!row) return

      const order = this.order()
      const item = row.getAttribute(dataKey('sortable-item'))

      this.value = order
      emit(this.$root, 'sorted', { item, position: order.indexOf(item), order })
    },

    move(row, step) {
      const rows = this.rows()
      const target = rows[rows.indexOf(row) + step]

      if (!target) return false

      this._moving = true

      try {
        step < 0 ? target.before(row) : target.after(row)
        this.handle(row)?.focus()
      } finally {
        this._moving = false
      }

      return true
    },

    grab(row) {
      this.grabbed = row
      this._origin = this.rows().indexOf(row)
      this.handle(row)?.setAttribute('aria-pressed', 'true')
      this.say(texts.grabbed, row)
    },

    drop() {
      const row = this.grabbed

      if (!row) return

      this.release()
      this.say(texts.dropped, row)

      if (this.rows().indexOf(row) !== this._origin) this.commit(row)
    },

    cancel() {
      const row = this.grabbed

      if (!row) return

      const rows = this.rows().filter((other) => other !== row)

      this._moving = true

      try {
        rows[this._origin] ? rows[this._origin].before(row) : rows[rows.length - 1]?.after(row)
        this.handle(row)?.focus()
      } finally {
        this._moving = false
      }

      this.release()
      this.say(texts.cancelled, row)
    },

    release() {
      this.handle(this.grabbed)?.setAttribute('aria-pressed', 'false')
      this.grabbed = null
    },

    onKeydown(event) {
      const handle = event.target.closest(dataSelector('sortable-handle'))
      const row = handle?.closest(dataSelector('sortable-item'))

      if (!row || row.parentElement !== this.$root) return

      const step = { ArrowUp: -1, ArrowDown: 1 }[event.key]

      if (step && event.altKey) {
        event.preventDefault()
        if (this.grabbed && this.grabbed !== row) this.drop()
        if (this.move(row, step)) {
          this.say(texts.moved, row)
          if (!this.grabbed) this.commit(row)
        }
        return
      }

      if (step && this.grabbed === row) {
        event.preventDefault()
        if (this.move(row, step)) this.say(texts.moved, row)
        return
      }

      if (event.key === ' ' || event.key === 'Enter') {
        event.preventDefault()
        this.grabbed === row ? this.drop() : this.grab(row)
        return
      }

      if (event.key === 'Escape' && this.grabbed === row) {
        event.preventDefault()
        event.stopPropagation()
        this.cancel()
      }
    }
  }
}
