import { queryData, bind, emit, setFieldValue, focusOnLabelClick, focusTargetOutside, dataSelector } from '../utils'
import { popover } from './popover'
import { listbox } from './listbox'
import { bindableField } from '../mixins/bindable-field'

export function combobox({
  value = null,
  multiple = false,
  trigger = null,
  creatable = false,
  nullable = false,
  texts = {}
} = {}) {
  const isInputTrigger = trigger === 'input'
  const _popover = popover({ mode: 'manual', position: 'bottom', align: 'start', matchTriggerWidth: true })
  const _listbox = listbox({ hideEmpty: false, clearOnSelect: !multiple, tabSelects: false, texts })
  const _bindableField = bindableField({
    key: 'combobox-field',
    serialize() {
      return this.valueString()
    },
    deserialize(raw) {
      if (!multiple) return raw
      if (Array.isArray(raw)) return [...raw]

      return raw ? String(raw).split(',').filter(Boolean) : []
    },
    // The hidden input would send '' for no value: a nullable property gets null instead.
    toWire: multiple
      ? function () {
          return [...(this.value ?? [])]
        }
      : nullable
        ? function () {
            return this.value ?? null
          }
        : null
  })

  return {
    query: '',
    createActive: false,
    ..._popover,
    ..._listbox,
    ..._bindableField,

    value: value ?? (multiple ? [] : null),
    combobox: null,
    disabled: false,
    _stopLabelFocus: null,
    _disabledObserver: null,

    selectedLabel() {
      if (multiple || this.value == null) return null

      const item = this.items.find((i) => String(this.getElementValue(i.el)) === String(this.value))

      return item ? item.title : null
    },

    selectedValues() {
      return multiple && Array.isArray(this.value) ? this.value : []
    },

    optionLabel(v) {
      const item = this.items.find((i) => String(this.getElementValue(i.el)) === String(v))

      return item?.title || String(v)
    },

    isDisabled() {
      return this.combobox.hasAttribute('disabled')
    },

    isReadonly() {
      return this.combobox.getAttribute('aria-readonly') === 'true'
    },

    valueString() {
      return multiple ? (this.value ?? []).join(',') : (this.value ?? null)
    },

    search() {
      const all = isInputTrigger && !multiple && !!this.input.value && this.input.value === (this.selectedLabel() ?? '')

      return _listbox.search.call(this, all ? '' : undefined)
    },

    syncInputDisplay() {
      if (!isInputTrigger) return

      setFieldValue(this.input, multiple ? '' : (this.selectedLabel() ?? ''))
    },

    destroy() {
      _popover.destroy.call(this)
      _listbox.destroy.call(this)
      this._stopLabelFocus?.()
      this._disabledObserver?.disconnect()
    },

    init() {
      _popover.init.call(this)
      _listbox.init.call(this)

      this.combobox = isInputTrigger ? this.input : queryData(this.$root, 'combobox')

      _bindableField.init.call(this)

      // The root is wire:ignore: Livewire syncs only the control's disabled attribute, the rest follows it.
      this.disabled = this.isDisabled()
      this._disabledObserver = new MutationObserver(() => (this.disabled = this.isDisabled()))
      this._disabledObserver.observe(this.combobox, { attributes: true, attributeFilter: ['disabled'] })

      if (creatable && this.list) {
        // The Create button sits after the list: owned by it, it is the list's last option for screen readers.
        const button = this.$root.querySelector(dataSelector('combobox-create'))

        if (button) this.list.setAttribute('aria-owns', button.id)
      }

      if (creatable && this.input) {
        bind(this.input, {
          ['@input']() {
            this.query = this.input.value
          },

          // Enter with no option highlighted creates the typed text.
          ['@keydown.enter'](event) {
            if (this.index !== null && this.index !== undefined) return
            if (!this.creatableQuery()) return

            event.preventDefault()
            this.create()
          }
        })
      }

      if (this.combobox && !('labels' in this.combobox)) {
        this._stopLabelFocus = focusOnLabelClick(this.combobox, () => this.isDisabled() || this.combobox.focus())
      }

      if (isInputTrigger) {
        bind(this.input, {
          ['@focus']() {
            if (this.isDisabled()) return
            this.open()
          },

          ['@blur']() {
            this.syncInputDisplay()
          },

          ['@keydown.arrow-down']() {
            if (!this.opened) this.open()
          },

          ['@keydown.arrow-up']() {
            if (!this.opened) this.open()
          },

          ['@input'](e) {
            if (e.isTrusted && !this.opened) this.open()
          },

          ['@keydown.backspace']() {
            if (this.isDisabled() || this.isReadonly()) return
            if (!multiple || this.input.value || this.value.length === 0) return
            this.remove(this.value.at(-1))
          }
        })

        this.syncInputDisplay()
      } else {
        bind(this.combobox, {
          ['@keydown.backspace.prevent']() {
            this.clearFromKeyboard()
          },

          ['@keydown.delete.prevent']() {
            this.clearFromKeyboard()
          },

          ['@click']() {
            if (this.isDisabled()) return
            this.combobox.focus()
            this.toggle()
          },

          ['@keydown.enter.prevent']() {
            if (this.isDisabled()) return
            if (!this.opened) return this.open()
            this.select(this.index)
          },

          ['@keydown.space.prevent']() {
            if (this.isDisabled()) return
            if (!this.opened) return this.open()
            this.select(this.index)
          },

          ['@keydown.arrow-up.prevent']() {
            if (this.isDisabled()) return
            if (!this.opened) return this.open()
            this.lastInteraction = 'keyboard'
            this.prev()
          },

          ['@keydown.arrow-down.prevent']() {
            if (this.isDisabled()) return
            if (!this.opened) return this.open()
            this.lastInteraction = 'keyboard'
            this.next()
          }
        })
      }

      bind([this.combobox, this.popoverElement, this.input, this.list], {
        ['@keydown.escape'](e) {
          if (!this.isOpened()) return

          e.preventDefault()
          this.closeAndFocus()
        }
      })

      bind(this.input, {
        ['@keydown.enter.prevent']() {}
      })

      // The popup stays rendered while it fades out, so a native Tab would land inside it: move on past it instead.
      bind([this.combobox, this.input], {
        ['@keydown.tab'](e) {
          if (!this.opened) return
          if (!multiple && this.filteredItems[this.index]) this.select(this.index)
          if (this.opened) this.close()

          const next = focusTargetOutside(this.$root, { backward: e.shiftKey })

          if (!next) return

          e.preventDefault()
          next.focus()
        }
      })

      bind(this.$root, {
        ['@click.outside']() {
          this.close()
        },

        ['@focusout'](event) {
          const to = event.relatedTarget

          if (to instanceof Element && !this.$root.contains(to) && this.isOpened()) this.close()
        },

        ['@selected']({ detail }) {
          this.pick(this.getElementValue(detail.button))
        },

        ['@filtered']() {
          this.syncChecked()
        }
      })

      this.$watch('value', () => {
        this.syncChecked()

        if (document.activeElement !== this.input) this.syncInputDisplay()
      })
      this.$nextTick(() => this.syncChecked())
    },

    open() {
      if (this.isDisabled()) return

      _popover.open.call(this, false)

      const highlightChosen = () => {
        const target = multiple ? this.value.at(-1) : this.value
        const index = this.filteredItems.findIndex((item) => String(this.getElementValue(item.el)) === String(target))
        this.index = index === -1 ? null : index
      }

      highlightChosen()

      requestAnimationFrame(() => {
        requestAnimationFrame(() => {
          this.input?.focus()
          if (this.input) highlightChosen()
        })
      })
    },

    close() {
      _popover.close.call(this)
      this.clear()
    },

    closeAndFocus() {
      this.close()
      this.combobox.focus()
    },

    isSelected(v) {
      if (!multiple) {
        return String(this.value ?? '') === String(v)
      }

      if (!Array.isArray(this.value) && this.value != null) {
        this.value = [this.value]
      }

      return this.value.map(String).includes(String(v))
    },

    creatableQuery() {
      const query = creatable ? (this.query ?? '').trim() : ''

      if (!query || this.isSelected(query)) return ''

      return this.items.some((item) => (item.title ?? '').toLowerCase() === query.toLowerCase()) ? '' : query
    },

    // The arrow keys reach Create after the last option and before the first, when it shows.
    next() {
      if (this.creatableQuery()) {
        const lastOption = this.filteredItems.findLastIndex((item) => !this.isItemDisabled(item))

        if (this.createActive) {
          this.setCreateActive(false)
          if (lastOption !== -1) _listbox.first.call(this)
          else this.setCreateActive(true)
          return
        }

        if (this.index === lastOption || lastOption === -1) {
          this.clear()
          this.setCreateActive(true)
          return
        }
      }

      _listbox.next.call(this)
    },

    prev() {
      if (this.creatableQuery()) {
        const firstOption = this.filteredItems.findIndex((item) => !this.isItemDisabled(item))

        if (this.createActive) {
          this.setCreateActive(false)
          if (firstOption !== -1) _listbox.last.call(this)
          else this.setCreateActive(true)
          return
        }

        if (this.index === null || this.index === firstOption) {
          this.clear()
          this.setCreateActive(true)
          return
        }
      }

      _listbox.prev.call(this)
    },

    clear() {
      _listbox.clear.call(this)
      this.setCreateActive(false)
    },

    setActive(index) {
      // The index watcher runs after Create took the highlight: leave its aria-activedescendant alone.
      if (index === null && this.createActive) return
      if (index !== null) this.setCreateActive(false)
      _listbox.setActive.call(this, index)
    },

    setCreateActive(active) {
      const button = this.$root.querySelector(dataSelector('combobox-create'))

      this.createActive = active && !!button

      if (!button) return

      button.toggleAttribute('data-active', this.createActive)

      if (this.createActive) {
        ;[this.list, this.input].forEach((el) => el?.setAttribute('aria-activedescendant', button.id))
        button.scrollIntoView({ block: 'nearest' })
      } else if (this.list?.getAttribute('aria-activedescendant') === button.id) {
        ;[this.list, this.input].forEach((el) => el?.removeAttribute('aria-activedescendant'))
      }
    },

    create() {
      const query = this.creatableQuery()

      if (!query || this.isDisabled() || this.isReadonly()) return

      // On the hidden input, like picked: the element the tag's attributes (x-on:created) go to.
      emit(this.field ?? this.$root, 'created', { value: query })
      if (this.input) setFieldValue(this.input, '')
      this.query = ''
      this.pick(query)
    },

    pick(v) {
      if (multiple) {
        this.value = this.isSelected(v) ? this.value.filter((x) => String(x) !== String(v)) : [...this.value, v]

        if (isInputTrigger) {
          this.syncInputDisplay()
          this.search()
        }
      } else {
        this.value = v
        if (isInputTrigger) this.syncInputDisplay()
        this.closeAndFocus()
      }

      this.dispatchPicked(this.value)
    },

    remove(v) {
      if (!multiple || this.isReadonly()) return
      this.value = this.value.filter((x) => String(x) !== String(v))
      this.dispatchPicked(this.value)
    },

    clearFromKeyboard() {
      if (this.isDisabled() || this.isReadonly() || this.opened) return

      if (multiple) {
        if (this.value.length) this.remove(this.value.at(-1))
      } else {
        this.clearValue()
      }
    },

    clearValue() {
      if (this.isDisabled() || this.isReadonly()) return

      const had = multiple ? this.value?.length > 0 : this.value != null

      this.value = multiple ? [] : null
      this.syncInputDisplay()

      if (had) this.dispatchPicked(this.value)
    },

    syncChecked() {
      this.items.forEach((item) => {
        const selected = this.isSelected(this.getElementValue(item.el))
        const mark = queryData(item.el, 'checkmark')
        if (mark) mark.classList.toggle('invisible', !selected)
        item.li.setAttribute('aria-selected', String(selected))
      })
    },

    getElementValue(el) {
      return el.getAttribute('value') ?? el.textContent?.trim() ?? null
    }
  }
}
