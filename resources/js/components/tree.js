import {
  dataKey,
  dataSelector,
  emit,
  focusOnLabelClick,
  isRtl,
  keepAttributesOnMorph,
  onLivewireMorphUpdating,
  storageKey,
  browserStorage
} from '../utils'
import { bindableField } from '../mixins/bindable-field'

const ITEM = '[role=treeitem]'

export function tree({ value = null, checkable = false, selectable = false, expanded = false, persist = null } = {}) {
  const storage = browserStorage('local')
  const persistKey = persist ? storageKey('tree', persist) : null
  const _bindableField = bindableField({
    key: 'tree-field',
    serialize() {
      return checkable ? (this.value ?? []).join(',') : (this.value ?? null)
    },
    deserialize(raw) {
      if (!checkable) return raw === null || raw === undefined || raw === '' ? null : String(raw)
      if (Array.isArray(raw)) return raw.map(String)

      return raw ? String(raw).split(',').filter(Boolean) : []
    },
    toWire: checkable
      ? function () {
          return [...(this.value ?? [])]
        }
      : null
  })

  return {
    ..._bindableField,

    tree: null,
    value: checkable ? (value ?? []) : value,
    typed: '',
    _typedTimeout: null,
    _observer: null,
    _stopMorphHook: null,
    _stopLabelFocus: null,

    init() {
      _bindableField.init.call(this)

      this.tree = this.$root.querySelector('[role=tree]')

      if (!this.tree) return

      const stored = persistKey ? storage.get(persistKey) : null

      if (Array.isArray(stored)) {
        this.parents().forEach((item) => this.setExpanded(item, stored.includes(this.itemValue(item)), false))
      } else if (expanded) {
        this.parents().forEach((item) => this.setExpanded(item, true, false))
      }

      if (selectable && this.value !== null && this.value !== undefined) this.reveal(this.find(this.value))

      this.sync()

      this.$watch('value', () => this.sync())

      const own = (el) => el?.closest?.('[role=tree]') === this.tree

      this._stopMorphHook = [
        keepAttributesOnMorph(
          (el) => el.getAttribute?.('role') === 'treeitem' && own(el),
          // An item the update left without children must not come back as a branch.
          (el, toEl) => [
            ...(toEl.hasAttribute('aria-expanded') ? ['aria-expanded'] : []),
            'aria-checked',
            'aria-selected',
            'tabindex'
          ]
        ),
        onLivewireMorphUpdating(({ el, toEl }) => {
          if (toEl && el?.getAttribute?.('role') === 'group' && own(el)) toEl.hidden = el.hidden
        })
      ]

      this._observer = new MutationObserver(() => this.sync())
      this._observer.observe(this.tree, { childList: true, subtree: true })

      this._stopLabelFocus = focusOnLabelClick(this.tree, () =>
        this.focusItem(this.visibleItems().find((item) => item.getAttribute('tabindex') === '0'))
      )

      this.tree.addEventListener('keydown', (event) => this.onKeydown(event))
      this.tree.addEventListener('click', (event) => this.onClick(event))
      this.tree.addEventListener('focusin', (event) => {
        const item = event.target.closest(ITEM)
        if (item && own(item)) this.setCurrent(item)
      })
    },

    destroy() {
      this._observer?.disconnect()
      this._stopMorphHook?.forEach((stop) => stop())
      this._stopLabelFocus?.()
      clearTimeout(this._typedTimeout)
    },

    items() {
      return Array.from(this.tree.querySelectorAll(ITEM))
    },

    parents() {
      return this.items().filter((item) => this.isParent(item))
    },

    visibleItems() {
      return this.items().filter((item) => !item.parentElement.closest('[role=group][hidden]'))
    },

    find(value) {
      return this.items().find((item) => this.itemValue(item) === String(value)) ?? null
    },

    // Opens the ancestors of an item, so the selected one is reachable on load.
    reveal(item) {
      for (let parent = item && this.parentItem(item); parent; parent = this.parentItem(parent)) {
        this.setExpanded(parent, true, false)
      }
    },

    itemValue(item) {
      return item.getAttribute(dataKey('tree-item')) ?? ''
    },

    isParent(item) {
      return item.hasAttribute('aria-expanded')
    },

    isExpanded(item) {
      return item.getAttribute('aria-expanded') === 'true'
    },

    isDisabled(item) {
      const disabled = item.closest('[aria-disabled=true]')

      return !!disabled && this.tree.contains(disabled)
    },

    group(item) {
      return item.querySelector(':scope > [role=group]')
    },

    children(item) {
      const group = item ? this.group(item) : this.tree

      return group ? Array.from(group.querySelectorAll(`:scope > ${ITEM}`)) : []
    },

    parentItem(item) {
      const parent = item.parentElement.closest(ITEM)

      return parent && this.tree.contains(parent) ? parent : null
    },

    setExpanded(item, open, notify = true) {
      if (!this.isParent(item) || this.isExpanded(item) === open) return

      item.setAttribute('aria-expanded', String(open))

      const group = this.group(item)
      if (group) group.hidden = !open

      if (!notify) return

      if (persistKey) {
        storage.set(
          persistKey,
          this.parents()
            .filter((parent) => this.isExpanded(parent))
            .map((parent) => this.itemValue(parent))
        )
      }

      emit(this.$root, 'toggled', { value: this.itemValue(item), expanded: open })
    },

    toggle(item) {
      this.setExpanded(item, !this.isExpanded(item))
    },

    setCurrent(item) {
      this.items().forEach((other) => {
        const tabindex = other === item ? '0' : '-1'
        if (other.getAttribute('tabindex') !== tabindex) other.setAttribute('tabindex', tabindex)
      })
    },

    focusItem(item) {
      if (!item) return

      this.setCurrent(item)
      item.focus()
    },

    // Bottom-up, so each parent sums its children once: aria-checked for every item in one pass.
    syncChecks() {
      const checked = new Set(this.value ?? [])
      const counts = new Map()

      this.items()
        .reverse()
        .forEach((item) => {
          let total = 0
          let on = 0

          if (this.isParent(item) && this.children(item).length) {
            this.children(item).forEach((child) => {
              const count = counts.get(child)
              total += count.total
              on += count.on
            })
          } else {
            total = 1
            on = checked.has(this.itemValue(item)) ? 1 : 0
          }

          counts.set(item, { total, on })

          const state = on === 0 ? 'false' : on === total ? 'true' : 'mixed'
          if (item.getAttribute('aria-checked') !== state) item.setAttribute('aria-checked', state)
        })
    },

    syncSelection() {
      const selected = this.value === null || this.value === undefined ? null : String(this.value)

      this.items().forEach((item) => {
        const state = String(this.itemValue(item) === selected)
        if (item.getAttribute('aria-selected') !== state) item.setAttribute('aria-selected', state)
      })
    },

    sync() {
      if (checkable) this.syncChecks()
      if (selectable) this.syncSelection()

      const items = this.visibleItems()
      const current = items.find((item) => item.getAttribute('tabindex') === '0')

      if (!current) {
        this.setCurrent(
          items.find((item) => item.getAttribute('aria-selected') === 'true') ??
            items.find((item) => item.getAttribute('aria-checked') === 'true') ??
            items[0]
        )
      }
    },

    leaves(item) {
      if (!this.isParent(item) || !this.children(item).length) return [item]

      return Array.from(item.querySelectorAll(ITEM)).filter(
        (leaf) => !this.isParent(leaf) || !this.children(leaf).length
      )
    },

    check(item) {
      if (this.isDisabled(item)) return

      const enabled = this.leaves(item)
        .filter((leaf) => !this.isDisabled(leaf))
        .map((leaf) => this.itemValue(leaf))

      if (!enabled.length) return

      const current = new Set(this.value ?? [])
      const on = enabled.every((leaf) => current.has(leaf))

      enabled.forEach((leaf) => (on ? current.delete(leaf) : current.add(leaf)))

      this.value = [...current]
      emit(this.$root, 'checked', { value: [...this.value] })
    },

    select(item) {
      if (this.isDisabled(item)) return

      this.value = this.itemValue(item)
      emit(this.$root, 'selected', { value: this.value })
    },

    activate(item) {
      if (checkable) this.check(item)
      else if (selectable) this.select(item)
      else this.toggle(item)
    },

    onClick(event) {
      const item = event.target.closest(ITEM)

      if (!item || !this.tree.contains(item)) return

      this.focusItem(item)

      if (event.target.closest(dataSelector('tree-toggle'))?.closest(ITEM) === item) {
        this.toggle(item)
        return
      }

      this.activate(item)
    },

    onKeydown(event) {
      const item = event.target.closest(ITEM)

      if (!item || event.target !== item || event.altKey || event.ctrlKey || event.metaKey) return

      const items = this.visibleItems()
      const index = items.indexOf(item)
      const rtl = isRtl(this.$root)
      const key = { ArrowRight: rtl ? 'in' : 'out', ArrowLeft: rtl ? 'out' : 'in' }[event.key] ?? event.key

      const handled = {
        ArrowDown: () => this.focusItem(items[index + 1]),
        ArrowUp: () => this.focusItem(items[index - 1]),
        Home: () => this.focusItem(items[0]),
        End: () => this.focusItem(items[items.length - 1]),
        out: () => {
          if (!this.isParent(item)) return
          if (this.isExpanded(item)) this.focusItem(this.children(item)[0])
          else this.setExpanded(item, true)
        },
        in: () => {
          if (this.isParent(item) && this.isExpanded(item)) this.setExpanded(item, false)
          else this.focusItem(this.parentItem(item))
        },
        Enter: () => this.activate(item),
        ' ': () => this.activate(item),
        '*': () => this.children(this.parentItem(item)).forEach((sibling) => this.setExpanded(sibling, true))
      }[key]

      if (handled) {
        event.preventDefault()
        handled()
        return
      }

      if (event.key.length === 1 && event.key.trim()) this.typeAhead(event.key, items, item)
    },

    typeAhead(key, items, item) {
      clearTimeout(this._typedTimeout)
      this.typed += key.toLowerCase()
      this._typedTimeout = setTimeout(() => (this.typed = ''), 500)

      // The same letter pressed again moves on to the next item starting with it.
      const repeated = [...this.typed].every((char) => char === this.typed[0])
      const search = repeated ? this.typed[0] : this.typed
      const start = items.indexOf(item)
      const from = search.length === 1 ? start + 1 : start
      const ordered = [...items.slice(from), ...items.slice(0, from)]
      const label = (el) =>
        el
          .querySelector(`:scope > * > ${dataSelector('tree-label')}`)
          ?.textContent.trim()
          .toLowerCase() ?? ''

      this.focusItem(ordered.find((el) => label(el).startsWith(search)))
    }
  }
}
