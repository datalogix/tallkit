import {
  dataKey,
  dataSelector,
  queryData,
  eventName,
  randomId,
  isRtl,
  onLivewireCommit,
  keepAttributesOnMorph,
  keepIdsOnMorph,
  afterTransition,
  toMilliseconds,
  isRendered,
  isTypingIn,
  placeNextTo,
  pushEscapeLayer,
  removeEscapeLayer
} from '../utils'
import { toggleable } from '../mixins/toggleable'

const LONG_PRESS = 500

const claimedEvents = new WeakSet()

export function popover({
  mode = 'hover',
  position = 'bottom',
  align = 'end',
  matchTriggerWidth = false,
  margin = 4,
  delay = 0
} = {}) {
  delay = toMilliseconds(delay)

  const _toggleable = toggleable()

  const usesClick = () =>
    !['manual', 'context'].includes(mode) && (window.matchMedia('(hover: none)').matches || mode === 'dropdown')

  return {
    ..._toggleable,

    _onPanelFocusIn: null,
    _lastFocused: null,
    _onScroll: null,
    _onResize: null,
    _onDialogClose: null,
    popoverElement: null,
    trigger: null,
    ariaTrigger: null,

    resizeObserver: null,
    mutationObserver: null,
    _stopPopoverCommits: null,
    _stopKeepIds: null,
    _syncObserver: null,
    _onBeforeToggle: null,
    _popoverId: null,
    _triggerId: null,
    _menuLabelledBy: null,
    _unbindTrigger: null,
    _stopOutsideClick: null,
    _rAF: null,
    _placed: false,
    _cancelPendingClose: null,
    _hoverCloseTimer: null,
    _hoverOpenTimer: null,

    _pointerOffset: null,
    _contextEvent: null,

    init() {
      _toggleable.init.call(this)

      this._onBeforeToggle = (e) => {
        if (e.newState === 'open' && this.isPopoverReadonly()) {
          e.preventDefault()
          return
        }

        queueMicrotask(() => {
          if (e.newState === 'open') {
            this.onOpen()
          } else {
            this.onClose()
          }
        })
      }

      this.refreshPopover()

      this._stopPopoverCommits = onLivewireCommit(({ succeed }) => {
        succeed(() => {
          if (!this.popoverElement?.matches(':popover-open')) return
          if (!this.$root?.isConnected) return

          this.boundSetPosition()
        })
      })

      this._stopKeepIds = keepIdsOnMorph(this.$root, () => [
        [this.ariaTrigger, this.trigger === this.$root.firstElementChild ? 'first' : null],
        [this.popoverElement, 'last']
      ])

      this._syncObserver = new MutationObserver((records) => {
        const relevant = records.some((record) =>
          record.type === 'childList'
            ? !this.popoverElement?.contains(record.target)
            : record.target === this.ariaTrigger || record.target === this.popoverElement
        )

        if (relevant) this.refreshPopover()
      })

      this._syncObserver.observe(this.$root, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: [
          'id',
          'tabindex',
          'aria-haspopup',
          'aria-expanded',
          'aria-controls',
          'aria-describedby',
          'aria-label',
          'aria-labelledby'
        ]
      })
    },

    resolvePopoverElement() {
      const last = this.$root.lastElementChild

      return last?.matches('[popover]') ? last : null
    },

    resolvePopoverTrigger() {
      const first = this.$root.firstElementChild

      return first !== this.popoverElement ? first : this.$root
    },

    refreshPopover() {
      if (!this.$root?.isConnected) return

      const popoverElement = this.resolvePopoverElement()
      const popoverChanged = popoverElement !== this.popoverElement

      if (popoverChanged) {
        this.releasePopoverElement()
        this.popoverElement = popoverElement
        this.adoptPopoverElement()
      }

      if (!this.popoverElement) return

      const trigger = this.resolvePopoverTrigger()

      if (trigger && (trigger !== this.trigger || popoverChanged)) {
        this.trigger = trigger
        this.ariaTrigger = trigger.matches(dataSelector('control'))
          ? trigger
          : (queryData(trigger, 'control') ?? trigger)

        this.bindPopoverTrigger()

        if (this.isOpened()) this.boundSetPosition()
      }

      this.syncPopoverTrigger()
    },

    releasePopoverElement() {
      if (!this.popoverElement) return

      this.popoverElement.removeEventListener('beforetoggle', this._onBeforeToggle)
      this.popoverElement.removeEventListener('focusin', this._onPanelFocusIn)

      this._cancelPendingClose?.()
      this.onClose()
    },

    adoptPopoverElement() {
      this._onPanelFocusIn ??= (event) => {
        this._lastFocused = event.target
      }
      this.popoverElement?.addEventListener('beforetoggle', this._onBeforeToggle)
      this.popoverElement?.addEventListener('focusin', this._onPanelFocusIn)
    },

    popoverRole() {
      return (
        this.popoverElement?.getAttribute('role') ??
        this.popoverElement?.querySelector('[role=menu], [role=listbox], [role=dialog]')?.getAttribute('role') ??
        null
      )
    },

    syncPopoverTrigger() {
      const el = this.ariaTrigger
      const popoverElement = this.popoverElement

      if (!el || !popoverElement) return

      if (!popoverElement.id) {
        popoverElement.id = this._popoverId ??= randomId('popover')
      }

      const set = (name, value) => {
        if (el.getAttribute(name) !== value) el.setAttribute(name, value)
      }
      const role = this.popoverRole()

      if (this.triggerTakesPopupAria()) {
        if (['menu', 'listbox', 'dialog'].includes(role) && !el.hasAttribute('aria-haspopup')) {
          set('aria-haspopup', role === 'menu' ? 'true' : role)
        }

        set('aria-expanded', this.isOpened() ? 'true' : 'false')
      }

      // A menu is named by the control that opens it, unless it was given a name of its own.
      const menu =
        role === 'menu'
          ? popoverElement.matches('[role=menu]')
            ? popoverElement
            : popoverElement.querySelector('[role=menu]')
          : null
      const labelledBy = menu?.getAttribute('aria-labelledby')

      if (menu && !menu.hasAttribute('aria-label') && (!labelledBy || labelledBy === this._menuLabelledBy)) {
        if (!el.id) el.id = this._triggerId ??= randomId('popover-trigger')

        this._menuLabelledBy = el.id

        if (labelledBy !== el.id) menu.setAttribute('aria-labelledby', el.id)
      }

      const current = el.getAttribute('aria-controls')
      const controlled = current ? document.getElementById(current) : null

      if (!controlled) {
        set('aria-controls', popoverElement.id)
      }

      if (
        mode === 'context' &&
        !this.trigger.hasAttribute('tabindex') &&
        !['A', 'BUTTON', 'INPUT', 'SELECT', 'TEXTAREA'].includes(this.trigger.tagName)
      ) {
        this.trigger.setAttribute('tabindex', '0')
      }
    },

    triggerTakesPopupAria() {
      return !!this.ariaTrigger?.matches('a[href], button, select, [role]:not([role=none]):not([role=presentation])')
    },

    setPopoverExpanded(expanded) {
      if (!this.ariaTrigger || !this.triggerTakesPopupAria()) return

      const value = expanded ? 'true' : 'false'

      if (this.ariaTrigger.getAttribute('aria-expanded') !== value) {
        this.ariaTrigger.setAttribute('aria-expanded', value)
      }
    },

    bindPopoverTrigger() {
      this.unbindPopoverTrigger()

      const trigger = this.trigger
      const cleanups = []
      const on = (target, type, handler) => {
        target.addEventListener(type, handler)
        cleanups.push(() => target.removeEventListener(type, handler))
      }

      if (usesClick()) {
        on(trigger, 'click', (event) =>
          this.toggle(!isTypingIn(event.target) && (this.popoverRole() !== 'menu' || event.detail === 0))
        )

        on(trigger, 'keydown', (event) => {
          if (
            !['ArrowDown', 'ArrowUp'].includes(event.key) ||
            (this.isOpened() && this.popoverRole() !== 'menu' && !isTypingIn(event.target))
          )
            return

          event.preventDefault()
          this.open(event.key === 'ArrowUp' ? 'last' : true)
        })

        const leaves = (event) => {
          const to = event.relatedTarget

          if (!(to instanceof Element) || !this.isOpened()) return
          if (this.trigger?.contains(to) || this.popoverElement?.contains(to)) return

          this.close()
        }

        on(trigger, 'focusout', leaves)
        if (this.popoverElement) on(this.popoverElement, 'focusout', leaves)
      } else if (mode === 'hover') {
        on(trigger, 'mouseenter', () => this.hoverOpen())
        on(trigger, 'mouseleave', () => this.hoverClose())

        const holdsFocus = (el) => !!el && (this.trigger?.contains(el) || this.popoverElement?.contains(el))

        on(trigger, 'focusin', (event) => {
          if (!event.target.matches?.(':focus-visible')) return

          this.cancelHoverClose()
          this.open(false)
        })
        on(trigger, 'focusout', (event) => {
          if (!holdsFocus(event.relatedTarget)) this.close()
        })

        if (this.popoverElement) {
          on(this.popoverElement, 'focusout', (event) => {
            if (!holdsFocus(event.relatedTarget)) this.close()
          })

          on(this.popoverElement, 'mouseenter', () => {
            this.cancelHoverClose()

            if (this._cancelPendingClose) this.open(false)
          })
          on(this.popoverElement, 'mouseleave', () => this.hoverClose())
        }
      } else if (mode === 'context') {
        let pressTimer = null
        let pressStart = null
        let pressed = false

        const cancelPress = () => {
          clearTimeout(pressTimer)
          pressTimer = null
        }

        const openAt = ({ clientX, clientY }) => {
          const rect = trigger.getBoundingClientRect()

          this._pointerOffset = { x: clientX - rect.left, y: clientY - rect.top }

          if (this.isOpened()) this.boundSetPosition()
          else this.open()
        }

        cleanups.push(
          cancelPress,
          keepAttributesOnMorph((el) => el === trigger, ['tabindex'])
        )

        on(trigger, 'contextmenu', (event) => {
          if (claimedEvents.has(event)) return

          claimedEvents.add(event)
          this._contextEvent = event
          event.preventDefault()
          cancelPress()

          if (pressed) return

          openAt(event)
        })

        on(trigger, 'pointerdown', (event) => {
          pressed = false
          cancelPress()

          if (event.pointerType !== 'touch' || claimedEvents.has(event)) return

          claimedEvents.add(event)
          pressStart = { clientX: event.clientX, clientY: event.clientY }
          pressTimer = setTimeout(() => {
            pressTimer = null
            pressed = true
            openAt(pressStart)
          }, LONG_PRESS)
        })

        on(trigger, 'pointermove', (event) => {
          if (pressTimer && Math.hypot(event.clientX - pressStart.clientX, event.clientY - pressStart.clientY) > 10)
            cancelPress()
        })
        on(trigger, 'pointerup', cancelPress)
        on(trigger, 'pointercancel', cancelPress)

        on(trigger, 'click', (event) => {
          if (!pressed) return

          pressed = false
          event.preventDefault()
          event.stopPropagation()
        })

        on(trigger, 'keydown', (event) => {
          if (event.key !== 'ContextMenu' && !(event.shiftKey && event.key === 'F10')) return
          if (claimedEvents.has(event)) return

          claimedEvents.add(event)
          event.preventDefault()
          this._pointerOffset = null

          if (this.isOpened()) this.boundSetPosition()
          else this.open()
        })

        if (this.popoverElement)
          on(this.popoverElement, 'focusout', (event) => {
            const to = event.relatedTarget

            if (to instanceof Element && this.isOpened() && !this.popoverElement.contains(to)) this.close()
          })
      }

      on(trigger, eventName('open'), () => {
        this._pointerOffset = null
        this.open()
      })
      on(trigger, eventName('close'), () => this.close())

      this._unbindTrigger = () => cleanups.forEach((cleanup) => cleanup())
    },

    unbindPopoverTrigger() {
      this.cancelHoverOpen()
      this.cancelHoverClose()
      this._unbindTrigger?.()
      this._unbindTrigger = null
    },

    hoverOpen() {
      this.cancelHoverClose()
      this.cancelHoverOpen()

      if (!delay || this.isOpened() || this._cancelPendingClose) {
        this.open(false)
        return
      }

      this._hoverOpenTimer = setTimeout(() => {
        this._hoverOpenTimer = null
        this.open(false)
      }, delay)
    },

    cancelHoverOpen() {
      clearTimeout(this._hoverOpenTimer)
      this._hoverOpenTimer = null
    },

    hoverClose() {
      this.cancelHoverOpen()
      this.cancelHoverClose()
      this._hoverCloseTimer = setTimeout(() => this.close(), 100)
    },

    cancelHoverClose() {
      clearTimeout(this._hoverCloseTimer)
      this._hoverCloseTimer = null
    },

    listenOutsideClick() {
      this.stopOutsideClick()

      const handler = (e) => {
        if (!e.target?.isConnected) return

        if (usesClick()) {
          if (this.trigger?.contains(e.target)) return

          if (
            (this.popoverElement?.hasAttribute('data-keep-open') ||
              e.target.hasAttribute('data-keep-open') ||
              e.target.closest('[data-keep-open]')) &&
            this.popoverElement?.contains(e.target)
          ) {
            return
          }
        } else if (mode === 'context') {
          if (e === this._contextEvent) return
          if (
            this.popoverElement?.contains(e.target) &&
            (e.type === 'contextmenu' ||
              this.popoverElement.hasAttribute('data-keep-open') ||
              e.target.closest('[data-keep-open]'))
          )
            return
        } else {
          return
        }

        this.close()
      }

      const types = mode === 'context' ? ['click', 'contextmenu'] : ['click']

      types.forEach((type) => document.addEventListener(type, handler))
      this._stopOutsideClick = () => types.forEach((type) => document.removeEventListener(type, handler))
    },

    stopOutsideClick() {
      this._stopOutsideClick?.()
      this._stopOutsideClick = null
    },

    destroy() {
      this.onClose()
      this.stopOutsideClick()
      this.unbindPopoverTrigger()
      this._stopPopoverCommits?.()
      this._stopKeepIds?.()
      this._syncObserver?.disconnect()
      this.popoverElement?.removeEventListener('beforetoggle', this._onBeforeToggle)
    },

    isPopoverReadonly() {
      return (
        this.ariaTrigger?.getAttribute('aria-readonly') === 'true' ||
        !!this.ariaTrigger?.hasAttribute(dataKey('readonly'))
      )
    },

    open(focus = true) {
      if (this.isPopoverReadonly()) return

      requestAnimationFrame(() => {
        if (!this.popoverElement?.isConnected) this.refreshPopover()
        if (!this.popoverElement?.isConnected) return

        if (this._cancelPendingClose) {
          this._cancelPendingClose()
          this._cancelPendingClose = null
          this.onOpen()
        } else if (this.popoverElement.matches(':popover-open')) {
          if (!focus) return
        } else {
          this.popoverElement.showPopover()
        }

        this.$nextTick(() =>
          requestAnimationFrame(() => {
            if (!this.popoverElement?.matches(':popover-open')) return

            // A hidden panel can't take the focus: place it now if its resize observer hasn't yet.
            if (!this._placed) this.setPosition()

            const chosen = this.popoverElement.querySelector(
              '[role=option][data-active]:not([data-active="false"]), [role=option][aria-selected="true"]'
            )

            chosen?.scrollIntoView({ block: 'nearest' })

            if (!focus) return

            const items = Array.from(
              this.popoverElement.querySelectorAll(
                '[role=menuitem], [role=menuitemcheckbox], [role=menuitemradio], [role=option], [role=tab], [role=gridcell][tabindex="0"]'
              )
            ).filter((item) => !item.disabled && item.getAttribute('aria-disabled') !== 'true' && isRendered(item))

            const autofocus = Array.from(this.popoverElement.querySelectorAll('[autofocus]')).find(
              (el) => !el.disabled && isRendered(el)
            )
            const selected =
              focus === 'last' ? null : items.find((item) => item.getAttribute('aria-selected') === 'true')

            ;(autofocus ?? selected ?? (focus === 'last' ? items.at(-1) : items[0]) ?? this.popoverElement).focus()
          })
        )
      })
    },

    close() {
      this.cancelHoverOpen()

      requestAnimationFrame(() => {
        if (!this.popoverElement?.isConnected) return
        if (!this.popoverElement.matches(':popover-open')) return
        if (this._cancelPendingClose) return

        this.onClose()

        const target = this.popoverElement.firstElementChild ?? this.popoverElement

        const cancel = afterTransition(target, () => {
          this._cancelPendingClose = null

          if (this.popoverElement?.isConnected && this.popoverElement.matches(':popover-open')) {
            const active = document.activeElement
            const lost =
              (!active || active === document.body) &&
              !!this._lastFocused &&
              this.popoverElement.contains(this._lastFocused) &&
              !isRendered(this._lastFocused)
            const hadFocus = this.popoverElement.contains(active) || lost

            this._lastFocused = null
            this.popoverElement.hidePopover()

            if (hadFocus) this.ariaTrigger?.focus?.()
          }
        })

        this._cancelPendingClose = () => {
          cancel()
          this._cancelPendingClose = null
        }
      })
    },

    onOpen() {
      pushEscapeLayer(this)
      _toggleable.open.call(this)
      this.setPopoverExpanded(true)
      this.listenOutsideClick()

      this._onScroll ??= () => this.boundSetPosition()
      this._onResize ??= () => this.boundSetPosition()

      window.addEventListener('scroll', this._onScroll, true)
      window.addEventListener('resize', this._onResize, true)

      this._onDialogClose ??= (event) => {
        if (event.target instanceof HTMLDialogElement && event.target.contains(this.$root)) this.close()
      }
      document.addEventListener('close', this._onDialogClose, true)

      // Hidden until placed: until its content shows, the open panel can't be measured and sits at the page's corner.
      this._placed = false
      this.popoverElement.style.visibility = 'hidden'

      // A resize observer runs before the paint, so the first placement happens in the frame the content shows.
      this.resizeObserver = new ResizeObserver(() => (this._placed ? this.boundSetPosition() : this.setPosition()))
      this.resizeObserver.observe(this.trigger)
      this.resizeObserver.observe(this.popoverElement)

      this.mutationObserver = new MutationObserver(() => this.boundSetPosition())
      this.mutationObserver.observe(this.trigger, {
        childList: true
      })

      this.mutationObserver.observe(this.popoverElement, {
        childList: true
      })

      this.setPosition()
    },

    onClose() {
      removeEscapeLayer(this)

      if (this.isClosed()) return

      _toggleable.close.call(this)
      this.setPopoverExpanded(false)
      this.stopOutsideClick()

      window.removeEventListener('scroll', this._onScroll, true)
      window.removeEventListener('resize', this._onResize, true)
      document.removeEventListener('close', this._onDialogClose, true)

      this.resizeObserver?.disconnect()
      this.resizeObserver = null

      this.mutationObserver?.disconnect()
      this.mutationObserver = null

      if (this._rAF) {
        cancelAnimationFrame(this._rAF)
        this._rAF = null
      }
    },

    setPosition() {
      if (!this.popoverElement?.isConnected) return
      if (!this.popoverElement.matches(':popover-open')) return

      if (!this.trigger?.isConnected) return

      let triggerRect = this.trigger.getBoundingClientRect()

      if (mode === 'context' && this._pointerOffset) {
        const x = triggerRect.left + this._pointerOffset.x
        const y = triggerRect.top + this._pointerOffset.y

        triggerRect = { top: y, bottom: y, left: x, right: x, height: 0, width: 0 }
      }

      if (matchTriggerWidth) {
        this.popoverElement.style.width = `${triggerRect.width}px`
      }

      if (!placeNextTo(this.popoverElement, triggerRect, { position, align, margin, rtl: isRtl(this.trigger) })) return

      if (!this._placed) {
        this._placed = true
        this.popoverElement.style.removeProperty('visibility')
      }
    },

    boundSetPosition() {
      if (this._rAF) return

      this._rAF = requestAnimationFrame(() => {
        this.setPosition()
        this._rAF = null
      })
    }
  }
}
