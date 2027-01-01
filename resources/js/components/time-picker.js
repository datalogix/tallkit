import {
  dateTimeFormatter,
  queryData,
  parseCommaList,
  padDatePart,
  timeToMinutes,
  parseTypedTime,
  resolveLocale,
  toNumber,
  typedError,
  findFieldInput,
  focusTargetOutside
} from '../utils'
import { popover } from './popover'
import { bindableField } from '../mixins/bindable-field'
import { serverOptions } from '../mixins/server-options'

const FORMATS = ['12-hour', '24-hour']
const MINUTES_IN_DAY = 24 * 60

export function timePicker({
  value = null,
  multiple = null,
  format = null,
  locale = null,
  interval = null,
  min = null,
  max = null,
  unavailable = null,
  openTo = null,
  trigger = null,
  patternLetters = {},
  typedMessages = {}
} = {}) {
  if (format && !FORMATS.includes(format)) {
    console.warn(
      `[tallkit] tk:time-picker received an invalid "format" ("${format}"). Expected one of: ${FORMATS.join(', ')}. Falling back to the locale default.`
    )
    format = null
  }

  interval = Math.max(1, toNumber(interval) || 30)
  openTo = openTo ? parseTypedTime(openTo) : null
  multiple = Boolean(multiple)

  const parseRanges = (list) =>
    parseCommaList(list)
      .map((token) => {
        if (token.includes('-')) {
          const [start, end] = token.split('-').map((part) => parseTypedTime(part))

          return start && end ? [start, end] : null
        }

        const single = parseTypedTime(token)

        return single ? [single, single] : null
      })
      .filter(Boolean)

  const _popover = popover({ mode: 'dropdown', position: 'bottom', align: 'start', matchTriggerWidth: true })
  const _bindableField = bindableField({
    key: 'time-picker',
    serialize() {
      return multiple ? (this.value ?? []).join(',') : (this.value ?? null)
    },
    deserialize(raw) {
      return this.parseInitialValue(raw)
    }
  })

  return {
    ..._popover,
    ..._bindableField,
    ...serverOptions(),

    minTime: min ? parseTypedTime(min) : null,
    maxTime: max ? parseTypedTime(max) : null,
    unavailableRanges: parseRanges(unavailable),

    // The list is built on the first open: most pickers on a page are never opened.
    rendered: false,
    value: null,
    typed: '',
    typing: false,
    typedInvalid: false,

    locale: resolveLocale(locale),

    destroy() {
      _popover.destroy.call(this)
      this.stopFollowingServerOptions()
    },

    setLimits({ min = null, max = null, unavailable = null } = {}) {
      this.minTime = min ? parseTypedTime(min) : null
      this.maxTime = max ? parseTypedTime(max) : null
      this.unavailableRanges = parseRanges(unavailable)
    },

    init() {
      _popover.init.call(this)
      this.followServerOptions((next) => this.setLimits(next))

      this.value = this.parseInitialValue(value)

      _bindableField.init.call(this)
      this.syncTyped()

      this.$watch('value', () => {
        if (!this.typing) this.syncTyped()
      })

      this.$watch('typed', () => {
        if (!this.typing) return

        this.commitTyped()
      })
    },

    isDisabled() {
      return !!queryData(this.$root, 'control')?.disabled
    },

    open(focus = true) {
      if (this.isDisabled()) return

      this.rendered = true
      _popover.open.call(this, false)

      if (focus) this.$nextTick(() => requestAnimationFrame(() => this.focusSlot(focus)))
    },

    focusSlot(focus) {
      if (!this.isOpened()) return

      const options = [...this.$root.querySelectorAll('[role=option]')].filter((option) => !option.disabled)
      const target = this.slotTarget()

      ;(focus === 'last' ? options.at(-1) : target && !target.disabled ? target : options[0])?.focus()
    },

    slotTarget() {
      const selected = this.$root.querySelector('[role=option][aria-selected="true"]')
      const time = selected ? null : (!multiple && this.value) || openTo

      return selected ?? (time ? this.$root.querySelector(`[data-slot="${this.nearestSlot(time)}"]`) : null)
    },

    onOpen() {
      this.rendered = true
      _popover.onOpen.call(this)
      this.$nextTick(() => this.scrollToSelected())
    },

    parseInitialValue(raw) {
      if (multiple) {
        if (!raw) return []

        const list = Array.isArray(raw) ? raw : parseCommaList(raw)

        return list.map((v) => parseTypedTime(v)).filter(Boolean)
      }

      if (!raw) return null
      if (Array.isArray(raw)) raw = raw[0]

      return parseTypedTime(raw)
    },

    slots() {
      const values = []

      for (let m = 0; m < MINUTES_IN_DAY; m += interval) {
        values.push(`${padDatePart(Math.floor(m / 60))}:${padDatePart(m % 60)}`)
      }

      return values
    },

    isTimeDisabled(hhmm) {
      if (this.minTime && this.maxTime && this.minTime > this.maxTime) {
        if (hhmm > this.maxTime && hhmm < this.minTime) return true
      } else {
        if (this.minTime && hhmm < this.minTime) return true
        if (this.maxTime && hhmm > this.maxTime) return true
      }

      return this.unavailableRanges.some(([start, end]) => hhmm >= start && hhmm <= end)
    },

    isSelected(hhmm) {
      if (multiple) return (this.value ?? []).includes(hhmm)

      return this.value === hhmm
    },

    select(hhmm) {
      if (this.isDisabled()) return
      if (this.isTimeDisabled(hhmm)) return

      if (multiple) {
        this.toggleMultiple(hhmm)
        this.dispatchPicked(this.value)
        return
      }

      this.value = this.value === hhmm ? null : hhmm
      this.dispatchPicked(this.value)
      this.close()
    },

    toggleMultiple(hhmm) {
      const current = this.value ?? []

      this.value = current.includes(hhmm) ? current.filter((v) => v !== hhmm) : [...current, hhmm].sort()
    },

    usesHour12() {
      if (format === '12-hour') return true
      if (format === '24-hour') return false

      try {
        return !!dateTimeFormatter(this.locale, { hour: 'numeric' }).resolvedOptions().hour12
      } catch {
        return false
      }
    },

    formatter() {
      const hour12 = format === '12-hour' ? true : format === '24-hour' ? false : undefined

      return dateTimeFormatter(this.locale, { hour: 'numeric', minute: '2-digit', hour12 })
    },

    formatSlot(hhmm) {
      const [h, m] = hhmm.split(':').map(Number)

      return this.formatter().format(new Date(2000, 0, 1, h, m))
    },

    formatted() {
      if (multiple) {
        return (this.value ?? []).length ? this.value.map((v) => this.formatSlot(v)).join(', ') : null
      }

      return this.value ? this.formatSlot(this.value) : null
    },

    typable() {
      return trigger === 'input' && !multiple
    },

    maskPattern() {
      return this.usesHour12() ? '99:99 aa' : '99:99'
    },

    typedPlaceholder() {
      const pattern = `${patternLetters.hour ?? 'hh'}:${patternLetters.minute ?? 'mm'}`

      return this.usesHour12() ? `${pattern} AM` : pattern
    },

    // Called from a clear button, whose own x-data is $root.
    typedInput() {
      return findFieldInput(this.field) ?? queryData(this.$root, 'input')
    },

    setTypedError(message = null) {
      this.typedInvalid = !!message
      typedError(this.typedInput(), message)
    },

    editable(hhmm) {
      if (!hhmm || !this.usesHour12()) return hhmm ?? ''

      const [h, m] = hhmm.split(':').map(Number)

      return `${padDatePart(h % 12 || 12)}:${padDatePart(m)} ${h < 12 ? 'AM' : 'PM'}`
    },

    syncTyped() {
      if (!this.typable()) return

      this.typed = this.editable(this.value)
      if (this.typedInvalid) this.setTypedError()
    },

    // Typed text the value never took (a wrong date) goes away on a reset, a clear or a value set from outside.
    discardTyped() {
      if (!this.typable()) return

      this.typing = false
      this.syncTyped()

      const input = this.typedInput()

      if (input && input.value !== this.typed) input.value = this.typed
    },

    onFieldReset() {
      this.discardTyped()
    },

    onExternalValue() {
      if (!this.typing) this.discardTyped()
    },

    commitTyped(final = false) {
      if (this.isDisabled()) return
      if (!this.typable()) return

      if (final && !this.typed.trim()) {
        this.setTypedError()

        if (this.value) {
          this.clear()
          this.dispatchPicked(this.value)
        }

        return
      }

      // While typing, an unfinished time waits; once the field is left, it is wrong.
      const invalid = () => final && this.setTypedError(typedMessages.invalid ?? 'Enter a valid time.')

      if ((this.typed.match(/\d/g) ?? []).length < 4) return invalid()
      if (!final && this.usesHour12() && !/[ap]m?\s*$/i.test(this.typed)) return

      const parsed = parseTypedTime(this.typed)

      if (!parsed) return invalid()
      if (this.isTimeDisabled(parsed)) {
        if (final) this.setTypedError(typedMessages.unavailable ?? 'This time is not available.')
        return
      }

      this.setTypedError()

      if (parsed !== this.value) {
        this.value = parsed
        this.dispatchPicked(parsed)
      }
    },

    // Tab leaves the field for the next one instead of going through the open list, which closes after a frame.
    onFieldTab(event) {
      if (!this.isOpened()) return

      const next = focusTargetOutside(this.$root, { backward: event.shiftKey })

      if (!next) return

      event.preventDefault()
      this.close()
      next.focus()
    },

    confirmTyped() {
      this.commitTyped(true)
      this.typing = false
      // A wrong time stays in the field with its message, rather than going back to the last one.
      if (!this.typedInvalid) this.syncTyped()
      this.close()
    },

    onFieldBlur(event) {
      if (!this.$root.contains(event.relatedTarget)) {
        this.confirmTyped()
        return
      }

      this.commitTyped(true)
      this.typing = false
      if (!this.typedInvalid) this.syncTyped()
    },

    clear() {
      this.value = multiple ? [] : null
      this.discardTyped()
    },

    nearestSlot(hhmm) {
      const target = timeToMinutes(hhmm)
      const values = this.slots()

      return values.reduce(
        (closest, slot) =>
          Math.abs(timeToMinutes(slot) - target) < Math.abs(timeToMinutes(closest) - target) ? slot : closest,
        values[0]
      )
    },

    moveSlotFocus(event) {
      if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return

      const options = [...event.currentTarget.querySelectorAll('[role=option]')].filter((option) => !option.disabled)

      if (!options.length) return

      event.preventDefault()

      const index = options.indexOf(document.activeElement)
      const next = {
        ArrowDown: Math.min(index + 1, options.length - 1),
        ArrowUp: Math.max(index - 1, 0),
        Home: 0,
        End: options.length - 1
      }[event.key]

      options[index === -1 ? 0 : next].focus()
    },

    scrollToSelected() {
      this.slotTarget()?.scrollIntoView({ block: 'nearest' })
    }
  }
}
