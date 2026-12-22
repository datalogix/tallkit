import Fuse from 'fuse.js'
import {
  announce,
  format,
  queryData,
  bind,
  debounce,
  setFieldValue,
  onLivewireCommit,
  generateId,
  emit,
  followLink,
  linkTarget,
  toNumber
} from '../utils'

// tk:listbox, and the list of combobox and autocomplete: filters its items with Fuse.js (the extra options) and
// moves the highlight with the keyboard; `hideEmpty` lists nothing until something is typed, Tab picks with tabSelects.
export function listbox({
  hideEmpty = false,
  clearOnSelect = false,
  autoHighlight = true,
  tabSelects = true,
  texts = {},
  ...fuseOptions
} = {}) {
  return {
    input: null,
    list: null,
    noRecords: null,

    items: [],
    filteredItems: [],

    index: null,
    fuse: null,
    lastInteraction: null,
    debouncedSearch: null,
    listboxCommitCleanup: null,
    _itemsByElement: null,
    _typed: false,

    init() {
      this.input = queryData(this.$root, 'input')
      this.list = this.$root.querySelector('[role=listbox]')
      this.noRecords = queryData(this.$root, 'listbox-no-records')

      this.refreshItems()

      this.listboxCommitCleanup = onLivewireCommit(({ component, succeed }) => {
        succeed(() => {
          if (!this.$root?.isConnected) return

          if (component?.el && !component.el.contains(this.$root)) return

          const shown = new Set(this.filteredItems)
          const stale = this.items.some((item) =>
            shown.has(item) ? item.li.hidden || item.li.dataset.index === undefined : !item.li.hidden
          )

          if (this.refreshItems() || stale) this.search()
        })
      })

      this.$watch(
        () => this.index,
        (index) => {
          this.setActive(index)
        }
      )

      this.debouncedSearch = debounce(() => this.search(), 150)

      bind(this.input, {
        ['@input'](e) {
          this.lastInteraction = 'keyboard'
          this._typed = e.isTrusted
          emit(this.$root, 'searched', { query: this.input.value })
          this.debouncedSearch()
        },

        ['@focus']() {
          this.search()
        },

        ['@blur']() {
          this.clear()
        },

        ['@keydown.escape'](e) {
          if (this.index === null) return

          e.preventDefault()
          this.clear()
        },

        ['@keydown.arrow-up'](e) {
          if (e.isComposing || e.keyCode === 229) return

          e.preventDefault()
          this.lastInteraction = 'keyboard'
          this.prev()
        },

        ['@keydown.arrow-down'](e) {
          if (e.isComposing || e.keyCode === 229) return

          e.preventDefault()
          this.lastInteraction = 'keyboard'
          this.next()
        },

        ['@keydown.enter'](e) {
          if (e.isComposing || e.keyCode === 229) return
          if (this.index === null || !this.filteredItems[this.index]) return

          e.preventDefault()
          this.select(this.index)
        },

        ['@keydown.tab']() {
          if (tabSelects) this.select(this.index)
        }
      })

      bind(this.list, {
        ['@focus']: () => {
          if (this.index !== null) return

          const chosen = this.filteredItems.findIndex((item) => item.el.getAttribute('aria-selected') === 'true')
          if (chosen === -1) this.first()
          else this.index = chosen
        },

        ['@mouseleave']: () => this.clear(),

        ['@mousedown']: (e) => {
          const item = e.target.closest('[role=option]')
          if (!item) return

          const target = linkTarget(e)
          if (!target) return

          const index = toNumber(item.dataset.index)

          if (index !== null) {
            this.select(index, target === '_blank')
          }
        },

        ['@mousemove']: (e) => {
          if (this.lastInteraction === 'keyboard' && e.movementX === 0 && e.movementY === 0) {
            return
          }

          this.lastInteraction = 'mouse'

          const item = e.target.closest('[role=option]')
          if (!item) return

          const index = toNumber(item.dataset.index)

          if (index === null) return
          if (this.isItemDisabled(this.filteredItems[index])) return

          if (this.index !== index) {
            this.index = index
          }
        },

        ['@keydown.escape'](e) {
          if (this.index === null) return

          e.preventDefault()
          this.clear()
        },

        ['@keydown.arrow-up.prevent']() {
          this.lastInteraction = 'keyboard'
          this.prev()
        },

        ['@keydown.arrow-down.prevent']() {
          this.lastInteraction = 'keyboard'
          this.next()
        },

        ['@keydown.home.prevent']() {
          this.lastInteraction = 'keyboard'
          this.first()
        },

        ['@keydown.end.prevent']() {
          this.lastInteraction = 'keyboard'
          this.last()
        },

        ['@keydown.enter.prevent']() {
          this.select(this.index)
        },

        ['@keydown.space.prevent']() {
          this.select(this.index)
        }
      })

      this.$nextTick(() => {
        this.search()
        emit(this.$root, 'ready')
      })
    },

    destroy() {
      this.listboxCommitCleanup?.()
    },

    refreshItems() {
      const items = Array.from(this.list.querySelectorAll('[role=option]')).map((item) => {
        if (item?.firstElementChild?.hasAttribute('disabled')) {
          item.setAttribute('aria-disabled', 'true')
        } else {
          item.removeAttribute('aria-disabled')
        }

        return {
          title: item.querySelector('[data-item-content]')?.textContent?.replace(/\s+/g, ' ').trim(),
          el: item.firstElementChild,
          li: item
        }
      })

      const key = (item) => `${item.title}\u0000${item.li.hasAttribute('aria-disabled')}`
      const previous = this._itemsByElement

      if (
        this.fuse &&
        previous &&
        previous.size === items.length &&
        items.every((item) => previous.get(item.li) === key(item))
      ) {
        return false
      }

      items.forEach((item) => {
        item.li.hidden = true
      })

      this.items = items
      this._itemsByElement = new Map(items.map((item) => [item.li, key(item)]))

      const fuseIndex = Fuse.createIndex(['title'], this.items)

      this.fuse = new Fuse(
        this.items,
        {
          ignoreDiacritics: true,
          includeScore: true,
          threshold: 0.1,
          ignoreLocation: true,
          keys: ['title'],
          ...fuseOptions
        },
        fuseIndex
      )

      return true
    },

    search(query = this.input ? this.input.value.trim() : '') {
      const typed = this._typed

      this._typed = false
      this.debouncedSearch?.cancel()
      this.clear()

      if (!query.length && hideEmpty) {
        this.items.forEach((item) => {
          item.li.hidden = true
        })
        this.filteredItems = []
        this.toggleNoRecords()
        return
      }

      const results = query
        ? this.fuse.search(query).sort((a, b) => a.refIndex - b.refIndex)
        : this.items.map((item) => ({ item }))
      const shown = new Set(results.map((result) => result.item))

      this.items.forEach((item) => {
        item.li.hidden = !shown.has(item)
      })

      this.filteredItems = results.map((result, index) => {
        result.item.li.dataset.index = String(index)

        return result.item
      })

      emit(this.$root, 'filtered', {
        list: this.list,
        items: this.items,
        filteredItems: this.filteredItems
      })

      if (autoHighlight && this.filteredItems.length && query.length) {
        this.$nextTick(() => this.first())
      }

      if (typed && query.length) this.announceCount()

      this.toggleNoRecords()
    },

    announceCount() {
      const count = this.filteredItems.length
      const text = count === 0 ? texts.none : count === 1 ? texts.one : texts.other

      announce(format(text, { count }))
    },

    isItemDisabled(item) {
      return !!item?.el?.hasAttribute('disabled')
    },

    prev() {
      if (this.filteredItems.length === 0) return

      let index =
        this.index === null
          ? this.filteredItems.length - 1
          : (this.index - 1 + this.filteredItems.length) % this.filteredItems.length

      for (let i = 0; i < this.filteredItems.length && this.isItemDisabled(this.filteredItems[index]); i++) {
        index = (index - 1 + this.filteredItems.length) % this.filteredItems.length
      }

      if (this.isItemDisabled(this.filteredItems[index])) return

      this.index = index
    },

    next() {
      if (this.filteredItems.length === 0) return

      let index = this.index === null ? 0 : (this.index + 1) % this.filteredItems.length

      for (let i = 0; i < this.filteredItems.length && this.isItemDisabled(this.filteredItems[index]); i++) {
        index = (index + 1) % this.filteredItems.length
      }

      if (this.isItemDisabled(this.filteredItems[index])) return

      this.index = index
    },

    first() {
      if (this.filteredItems.length === 0) return

      let index = 0

      while (index < this.filteredItems.length && this.isItemDisabled(this.filteredItems[index])) {
        index++
      }

      if (index >= this.filteredItems.length) return

      this.index = index
    },

    last() {
      if (this.filteredItems.length === 0) return

      let index = this.filteredItems.length - 1

      while (index >= 0 && this.isItemDisabled(this.filteredItems[index])) {
        index--
      }

      if (index < 0) return

      this.index = index
    },

    select(index, newTab = false) {
      if (index === null) return

      const item = this.filteredItems[index]
      if (!item) return

      const button = item.el
      if (!button || button.hasAttribute('disabled')) return

      const link = button.matches('a[href]')

      // No click for a new tab: wire:navigate would follow it in this one.
      if (link && newTab) {
        followLink(button, true)
      } else {
        const click = new Event('click', { bubbles: true, cancelable: true })
        button.dispatchEvent(click)

        // A synthetic click does not follow a link; wire:navigate follows it and prevents it, as a confirm would.
        if (link && !click.defaultPrevented) followLink(button)
      }

      if (clearOnSelect) {
        setFieldValue(this.input, '')
      }

      emit(this.$root, 'selected', { index, item, button })
    },

    setActive(index) {
      this.clearActive()

      if (index === null) return

      const item = this.filteredItems[index]
      if (!item) return

      item.el.dataset.active = 'true'

      if (!item.li.id) item.li.id = generateId('listbox-option')

      this.list.setAttribute('aria-activedescendant', item.li.id)
      ;(this.input ?? this.combobox)?.setAttribute('aria-activedescendant', item.li.id)

      item.li.scrollIntoView({
        block: 'nearest'
      })

      emit(this.$root, 'highlighted', { index, item })
    },

    clearActive() {
      this.filteredItems.forEach((item) => {
        delete item.el.dataset.active
      })

      this.list.removeAttribute('aria-activedescendant')
      ;(this.input ?? this.combobox)?.removeAttribute('aria-activedescendant')
    },

    clear() {
      this.clearActive()
      this.index = null
    },

    toggleNoRecords() {
      if (!this.noRecords) return

      if (this.filteredItems.length === 0 && this.input?.value && !hideEmpty) {
        this.noRecords.removeAttribute('hidden')
        this.list.setAttribute('hidden', '')
      } else {
        this.noRecords.setAttribute('hidden', '')
        this.list.removeAttribute('hidden')
      }
    }
  }
}
