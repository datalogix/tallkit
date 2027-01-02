import { announce, dataKey, dataSelector, emit, format, isRtl, onLivewireHook, onLivewireMorphed } from '../utils'

const isMarker = (node, text) => node?.nodeType === Node.COMMENT_NODE && node.textContent.trim() === text
const isBlank = (node) => node?.nodeType === Node.TEXT_NODE && !node.textContent.trim()
const keyOf = (el) => el?.getAttribute(dataKey('kanban-key')) ?? ''

function sibling(node, direction) {
  let next = node[direction]

  while (isBlank(next)) next = next[direction]

  return next
}

// The card with the Livewire markers of any @if around it, which must move with it or the morph moves nodes back.
function span(card) {
  let [first, last] = [card, card]

  for (;;) {
    const before = sibling(first, 'previousSibling')
    const after = sibling(last, 'nextSibling')

    if (!isMarker(before, '[if BLOCK]><![endif]') || !isMarker(after, '[if ENDBLOCK]><![endif]')) break
    ;[first, last] = [before, after]
  }

  const nodes = [first]

  while (nodes.at(-1) !== last) nodes.push(nodes.at(-1).nextSibling)

  return nodes
}

export function kanban({ group = 'kanban', texts = {} } = {}) {
  return {
    group,
    grabbed: null,
    _origin: null,
    _moving: false,
    _morphing: false,
    _board: null,
    _pending: null,
    _refocus: null,
    _stopMorph: null,
    _stopMorphed: null,

    init() {
      this.$root.addEventListener('keydown', (event) => this._onCardKeydown(event))
      // A button card would click on the keyup of the Space that grabbed or dropped it.
      this.$root.addEventListener('keyup', (event) => {
        if (event.key === ' ' && this._cardOf(event.target)) event.preventDefault()
      })
      this.$root.addEventListener('focusout', (event) => {
        // A morph moving the grabbed card takes its focus: that is no drop, and the server hasn't seen the move.
        if (this._moving || this._morphing || !this.grabbed || this.grabbed.contains(event.relatedTarget)) return

        this._dropCard()
      })
      // An update that reorders the cards can move the focused one, which takes the focus away from it.
      this._stopMorph = onLivewireHook('morph', ({ el }) => {
        if (!el?.contains(this.$root)) return

        const card = this._cardOf(document.activeElement)

        this._morphing = true
        this._pending = this.grabbed
          ? {
              list: keyOf(this.grabbed.parentElement),
              index: this._cards(this.grabbed.parentElement).indexOf(this.grabbed)
            }
          : null
        this._refocus = card ? keyOf(card) : null
      })
      this._stopMorphed = onLivewireMorphed(({ el }) => {
        if (!el?.contains(this.$root)) return

        this._morphing = false
        this._afterMorph()

        if (this._refocus === null) return

        const key = this._refocus

        this._refocus = null
        if (document.activeElement && document.activeElement !== document.body) return

        this._lists()
          .flatMap((list) => this._cards(list))
          .find((card) => keyOf(card) === key)
          ?.focus()
      })
    },

    destroy() {
      this._stopMorph?.()
      this._stopMorphed?.()
    },

    // The morph puts the cards back where the server has them. A grab over that same board goes on where it was;
    // when the server changed the board, the move is cancelled without an event.
    _afterMorph() {
      const card = this.grabbed
      const pending = this._pending

      this._pending = null
      if (!card) return

      const lists = this._lists()
      const current = lists.flatMap((list) => this._cards(list)).find((other) => keyOf(other) === keyOf(card))
      const list = lists.find((other) => keyOf(other) === pending?.list)
      const origin = lists.find((other) => keyOf(other) === keyOf(this._origin.list))

      if (current && list && origin && this._boardState() === this._board) {
        this.grabbed = current
        this._origin.list = origin
        this._place(current, list, pending.index)
        current.setAttribute(dataKey('kanban-grabbed'), '')

        return
      }

      this.grabbed = current ?? card
      this._releaseCard()
      this._say(texts.cancelled, current ?? card)
    },

    _boardState() {
      return JSON.stringify(this._lists().map((list) => [keyOf(list), this._cards(list).map(keyOf)]))
    },

    moved(card, position, column) {
      emit(this.$root, 'moved', { card, column, position })
    },

    _lists() {
      return Array.from(this.$root.querySelectorAll(dataSelector('kanban-cards'))).filter(
        (list) => list.closest(dataSelector('kanban')) === this.$root
      )
    },

    _cards(list) {
      return Array.from(list.querySelectorAll(`:scope > ${dataSelector('kanban-card')}`))
    },

    // Only a card with a key, in a list of this board, moves: the key is what moved sends.
    _cardOf(el) {
      const list = el?.parentElement

      return el?.hasAttribute?.(dataKey('kanban-key')) &&
        el.hasAttribute(dataKey('kanban-card')) &&
        list?.hasAttribute(dataKey('kanban-cards')) &&
        list.closest(dataSelector('kanban')) === this.$root
        ? el
        : null
    },

    _columnName(list) {
      const heading = list
        .closest(dataSelector('kanban-column'))
        ?.querySelector(`:scope > header ${dataSelector('heading')}`)

      return heading?.textContent.trim() || keyOf(list)
    },

    _cardName(card) {
      return card.getAttribute('aria-label') || card.innerText?.trim().replace(/\s+/g, ' ') || keyOf(card)
    },

    _say(text, card) {
      const list = card.parentElement
      const cards = this._cards(list)

      announce(
        format(text, {
          name: this._cardName(card),
          column: this._columnName(list),
          position: cards.indexOf(card) + 1,
          total: cards.length
        })
      )
    },

    // The index moved sends, counted as Sortable counts a drop's.
    _position(card) {
      return Array.from(card.parentElement.children)
        .filter((el) => el.tagName !== 'TEMPLATE')
        .indexOf(card)
    },

    _place(card, list, index) {
      const others = this._cards(list).filter((other) => other !== card)
      const nodes = span(card)
      const active = document.activeElement
      let reference = null

      if (others[index]) {
        reference = span(others[index])[0]
      } else if (others.length) {
        reference = span(others.at(-1)).at(-1).nextSibling
      } else {
        // An empty loop still leaves its markers: the card goes in between, where the server renders it.
        reference = [...list.childNodes].reverse().find((node) => isMarker(node, '[if ENDBLOCK]><![endif]')) ?? null
      }

      this._moving = true

      try {
        nodes.forEach((node) => list.insertBefore(node, reference))
        if (card.contains(active) && document.activeElement !== active) active.focus()
      } finally {
        this._moving = false
      }
    },

    _step(card, key) {
      const list = card.parentElement
      const index = this._cards(list).indexOf(card)
      const forward = isRtl(this.$root) ? 'ArrowLeft' : 'ArrowRight'
      const backward = forward === 'ArrowRight' ? 'ArrowLeft' : 'ArrowRight'
      const last = this._cards(list).length - 1

      if (key === 'ArrowUp' || key === 'ArrowDown' || key === 'Home' || key === 'End') {
        const to = { ArrowUp: index - 1, ArrowDown: index + 1, Home: 0, End: last }[key]

        if (to < 0 || to > last || to === index) return false

        this._place(card, list, to)

        return true
      }

      const lists = this._lists()
      const target = lists[lists.indexOf(list) + (key === forward ? 1 : key === backward ? -1 : 0)]

      if (!target || target === list) return false

      this._place(card, target, Math.min(index, this._cards(target).length))

      return true
    },

    _commitCard(card) {
      this.moved(keyOf(card), this._position(card), keyOf(card.parentElement))
    },

    _grabCard(card) {
      this.grabbed = card
      this._origin = { list: card.parentElement, index: this._cards(card.parentElement).indexOf(card) }
      this._board = this._boardState()
      card.setAttribute(dataKey('kanban-grabbed'), '')
      this._say(texts.grabbed, card)
    },

    _dropCard() {
      const card = this.grabbed

      if (!card) return

      const { list, index } = this._origin

      this._releaseCard()
      this._say(texts.dropped, card)

      if (card.parentElement !== list || this._cards(list).indexOf(card) !== index) this._commitCard(card)
    },

    _cancelCard() {
      const card = this.grabbed

      if (!card) return

      const { list, index } = this._origin

      if (list.isConnected) this._place(card, list, index)
      this._releaseCard()
      this._say(texts.cancelled, card)
    },

    _releaseCard() {
      this.grabbed?.removeAttribute(dataKey('kanban-grabbed'))
      this.grabbed = null
      this._origin = null
      this._board = null
    },

    _onCardKeydown(event) {
      const card = this._cardOf(event.target)

      if (!card || event.ctrlKey || event.metaKey) return

      const moves = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Home', 'End']

      if (moves.includes(event.key) && event.altKey) {
        event.preventDefault()
        if (this.grabbed && this.grabbed !== card) this._dropCard()
        if (this._step(card, event.key)) {
          this._say(texts.moved, card)
          if (this.grabbed !== card) this._commitCard(card)
        }
        return
      }

      if (moves.includes(event.key) && this.grabbed === card) {
        event.preventDefault()
        if (this._step(card, event.key)) this._say(texts.moved, card)
        return
      }

      // Enter keeps its click on a button or link card.
      if (event.key === ' ' || (event.key === 'Enter' && !card.matches('a, button'))) {
        event.preventDefault()
        this.grabbed === card ? this._dropCard() : this._grabCard(card)
        return
      }

      if (event.key === 'Escape' && this.grabbed === card) {
        event.preventDefault()
        event.stopPropagation()
        this._cancelCard()
      }
    }
  }
}
