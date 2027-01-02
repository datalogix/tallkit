import { announce, dataKey, dataSelector, emit, format, onFormReset, onLivewireHook, onLivewireMorphed } from '../utils'
import { bindableField } from '../mixins/bindable-field'

const isMarker = (node, text) => node?.nodeType === Node.COMMENT_NODE && node.textContent.trim() === text
const keyOf = (row) => row.getAttribute(dataKey('sortable-item'))
const isBlank = (node) => node.nodeType === Node.TEXT_NODE && !node.textContent.trim()

// A row with the Livewire markers of its loop iteration (and of any @if around it), from nodes[index].
function span(nodes, index) {
  let [from, to] = [index, index]

  for (;;) {
    let before = from - 1
    let after = to + 1

    while (before >= 0 && isBlank(nodes[before])) before--
    while (after < nodes.length && isBlank(nodes[after])) after++

    if (!isMarker(nodes[before], '[if BLOCK]><![endif]') || !isMarker(nodes[after], '[if ENDBLOCK]><![endif]')) {
      return [from, to]
    }

    ;[from, to] = [before, after]
  }
}

// The rows shown take the places their keys held in the model, so keys of rows the page hides (an @if) keep theirs.
function mergeOrder(previous, shown) {
  const visible = new Set(shown)
  const known = new Set(previous)
  const queue = shown.filter((key) => known.has(key))
  const merged = [...new Set(previous)].map((key) => (visible.has(key) ? queue.shift() : key))

  shown.forEach((key, index) => {
    if (known.has(key)) return

    merged.splice(index ? merged.indexOf(shown[index - 1]) + 1 : 0, 0, key)
  })

  return [...new Set(merged)]
}

export function sortableList({ texts = {}, named = false, old = [] } = {}) {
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
    _grabOrder: null,
    _moving: false,
    _morphing: false,
    _pending: null,
    _nodes: null,
    _stopMorph: null,
    _stopMorphed: null,
    _refocus: null,

    init() {
      _bindableField.init.call(this)

      if (old.length) this.arrange(old)
      // Without a model, the order the name[] inputs send starts from the rows.
      if (named && !this.value.length) this.value = this.order()
      // A form reset puts back the order, not the rows.
      if (this.field?.form) {
        onFormReset(this.$root, this.field.form, () => {
          if (JSON.stringify(this.value) !== JSON.stringify(this.order())) this.arrange(this.value)
        })
      }

      this.$root.addEventListener('keydown', (event) => this.onKeydown(event))
      this.$root.addEventListener('focusout', (event) => {
        // A morph moving the grabbed row takes its focus: that is no drop, and the order read mid-morph is half done.
        if (this._moving || this._morphing || !this.grabbed || this.grabbed.contains(event.relatedTarget)) return

        this.drop()
      })
      // Taken before a drag starts: Sortable moves the row without its Livewire markers.
      this.$root.addEventListener(
        'pointerdown',
        () => {
          this._nodes = [...this.$root.childNodes]
        },
        true
      )
      // A Livewire update that moves the rows (a new order from the server) takes the focus away from the grip.
      this._stopMorph = onLivewireHook('morph', ({ el }) => {
        if (!el?.contains(this.$root)) return

        const row = document.activeElement
          ?.closest(dataSelector('sortable-handle'))
          ?.closest(dataSelector('sortable-item'))

        this._morphing = true
        this._pending = this.grabbed ? this.order() : null
        this._refocus = row?.parentElement === this.$root ? keyOf(row) : null
      })
      this._stopMorphed = onLivewireMorphed(({ el }) => {
        if (!el?.contains(this.$root)) return

        this._morphing = false
        this.afterMorph()

        if (this._refocus === null) return

        const key = this._refocus

        this._refocus = null
        if (document.activeElement && document.activeElement !== document.body) return

        const row = this.rows().find((other) => keyOf(other) === key)

        if (row) this.handle(row)?.focus()
      })
    },

    destroy() {
      this._stopMorph?.()
      this._stopMorphed?.()
    },

    // The morph puts the rows back in the server's order. A grab still moving over that same order goes on where it was;
    // when the server changed the rows, the move is cancelled without sending anything.
    afterMorph() {
      const row = this.grabbed
      const pending = this._pending

      this._pending = null
      if (!row) return

      const current = this.rows().find((other) => keyOf(other) === keyOf(row))

      if (current && JSON.stringify(this.order()) === JSON.stringify(this._grabOrder)) {
        this.grabbed = current
        this.arrange(pending)
        this.handle(current)?.setAttribute('aria-pressed', 'true')

        return
      }

      this.grabbed = current ?? null
      this.release()
      this.say(texts.cancelled, current ?? row)
    },

    rows() {
      return Array.from(this.$root.querySelectorAll(`:scope > ${dataSelector('sortable-item')}`))
    },

    order() {
      return this.rows().map((row) => keyOf(row))
    },

    handle(row) {
      return row.querySelector(dataSelector('sortable-handle'))
    },

    label(row) {
      return row.getAttribute(dataKey('sortable-name')) || keyOf(row)
    },

    say(text, row) {
      const rows = this.rows()

      announce(format(text, { name: this.label(row), position: rows.indexOf(row) + 1, total: rows.length }))
    },

    // Called by x-sort after a drag: Sortable already moved the row, alone, and x-sort moves a loop marker after this.
    sorted(key) {
      const nodes = this._nodes
      const order = this.order()

      this._nodes = null
      if (nodes) queueMicrotask(() => this.arrange(order, nodes))

      this.commit(this.rows().find((row) => keyOf(row) === String(key)))
    },

    commit(row) {
      if (!row) return

      const shown = [...new Set(this.order())]
      const item = keyOf(row)
      const order = mergeOrder((this.value ?? []).map(String), shown)

      this.value = order
      emit(this.$root, 'sorted', { item, position: shown.indexOf(item), order })
    },

    // Puts the rows in this order in the places the keyed rows hold in nodes, each with its Livewire markers, which
    // the morph would otherwise repair by moving nodes (the focus with them); rows without a key keep their place.
    arrange(order, nodes = [...this.$root.childNodes]) {
      nodes = nodes.filter((node) => node.parentNode === this.$root)

      const slots = nodes.flatMap((node, index) =>
        node.nodeType === Node.ELEMENT_NODE && node.hasAttribute(dataKey('sortable-item'))
          ? [{ key: keyOf(node), range: span(nodes, index) }]
          : []
      )
      const ranges = new Map(slots.map(({ key, range }) => [key, range]))

      // Keys without a row are left out, and rows missing from the order keep their turn after the others.
      order = [...new Set(order.map(String).filter((key) => ranges.has(key)))]
      order.push(...slots.map(({ key }) => key).filter((key) => !order.includes(key)))
      const arranged = []
      let cursor = 0

      slots.forEach(({ range: [from, to] }, index) => {
        const [start, end] = ranges.get(order[index])

        arranged.push(...nodes.slice(cursor, from), ...nodes.slice(start, end + 1))
        cursor = to + 1
      })
      arranged.push(...nodes.slice(cursor))

      const active = this.$root.contains(document.activeElement) ? document.activeElement : null
      let previous = null

      this._moving = true

      try {
        for (const node of arranged) {
          if ((previous ? previous.nextSibling : this.$root.firstChild) !== node) {
            previous ? previous.after(node) : this.$root.prepend(node)
          }
          previous = node
        }

        if (active && document.activeElement !== active) active.focus()
      } finally {
        this._moving = false
      }
    },

    move(row, step) {
      const order = this.order()
      const from = order.indexOf(keyOf(row))
      const to = from + step

      if (to < 0 || to >= order.length) return false

      ;[order[from], order[to]] = [order[to], order[from]]
      this.arrange(order)

      return true
    },

    grab(row) {
      this.grabbed = row
      this._origin = this.rows().indexOf(row)
      this._grabOrder = this.order()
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

      const order = this.order().filter((key) => key !== keyOf(row))

      order.splice(this._origin, 0, keyOf(row))
      this.arrange(order)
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
