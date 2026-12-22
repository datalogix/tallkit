import {
  dataKey,
  dataSelector,
  bind,
  emit,
  eventName,
  isEscapeHandled,
  FOCUSABLE,
  isRendered,
  storageKey,
  getStoredText,
  setStoredText
} from '../utils'
import { toggleable } from '../mixins/toggleable'
import { stickable } from '../mixins/stickable'

// tk:sidebar: a drawer on small screens, with `stashable` hidden and `collapsible` narrowed on large ones (kept by
// `name` in storage); `sticky` sticks it, scrollToCurrent shows the current link. Listens to tallkit:sidebar-* events.
export function sidebar({
  name = null,
  sticky = false,
  stashable = false,
  collapsible = false,
  scrollToCurrent = true
} = {}) {
  const _toggleable = toggleable()
  const _sticky = stickable()

  return {
    ..._toggleable,
    ..._sticky,

    // Declared so Alpine keeps them on this component: an undeclared key is written to the outermost x-data.
    _onNavigating: null,
    _returnFocus: null,
    collapsed: false,
    wide: false,

    init() {
      _toggleable.init.call(this)

      if (sticky) {
        _sticky.init.call(this)
      }

      // Once per page load: a persisted sidebar (x-persist) is not initialized again by wire:navigate,
      // so its scroll position stays where the user left it.
      if (scrollToCurrent) {
        this.$nextTick(() => this.scrollToCurrent())
      }

      // wire:navigate moves a persisted sidebar to the new page, which resets the scroll of the
      // sidebar and of what scrolls inside it: keep both. Read right before the swap and written back
      // in onSwap, before the new page is painted, so the menu neither jumps to the top for a frame
      // nor loses its place when another link is followed before the previous navigation ends.
      if (this.$el.parentElement?.closest('[x-persist]')) {
        this._onNavigating = (event) => {
          const saved = this._saveScroll()

          event.detail?.onSwap?.(() => this._restoreScroll(saved))
        }

        document.addEventListener('livewire:navigating', this._onNavigating)
      }

      if (collapsible) this._initCollapse()

      if (stashable) {
        this.$el.removeAttribute('data-mobile-cloak')

        this.screenLg = window.innerWidth >= 1024

        bind(this.$el, {
          [':data-stashed']() {
            return !this.screenLg
          },

          [':inert']() {
            return !this.screenLg && !this.isOpened()
          },

          ['x-resize.document']() {
            this.screenLg = window.innerWidth >= 1024
          },

          [`@${eventName('sidebar-close')}.window`](event) {
            if ((event.detail?.name ?? null) === (name ?? null)) this.close()
          },

          // A persisted sidebar stays open across wire:navigate: close the drawer on the way out.
          ['@livewire:navigate.document']() {
            this.close()
          },

          [`@${eventName('sidebar-toggle')}.window`](event) {
            if ((event.detail?.name ?? null) === (name ?? null)) this.toggle()
          },

          ['@keydown.escape.window'](event) {
            if (this.isOpened() && !event.defaultPrevented && !isEscapeHandled(event)) this.close()
          },

          ['@keydown.tab'](event) {
            if (this.screenLg || !this.isOpened()) return

            const focusable = Array.from(this.$el.querySelectorAll(FOCUSABLE)).filter(isRendered)
            const [edge, target] = event.shiftKey ? [focusable[0], focusable.at(-1)] : [focusable.at(-1), focusable[0]]
            const active = document.activeElement

            if (
              target &&
              (active === edge ||
                (edge.type === 'radio' && edge.name && active.type === 'radio' && active.name === edge.name))
            ) {
              event.preventDefault()
              const next =
                (target.type === 'radio' &&
                  target.name &&
                  this.$el.querySelector(`input[type=radio][name="${CSS.escape(target.name)}"]:checked`)) ||
                target

              next.focus()
            }
          }
        })

        this._dispatchState()
      }
    },

    open() {
      const wasOpened = this.isOpened()

      this.$el.setAttribute('data-show-stashed-sidebar', '')
      _toggleable.open.call(this)
      this._dispatchState()

      if (!wasOpened) {
        this._focusInside()

        if (scrollToCurrent) this.$nextTick(() => this.scrollToCurrent())
      }
    },

    _initCollapse() {
      const key = storageKey('sidebar-collapsed', name ?? 'main')

      this.collapsed = getStoredText(key) === '1'
      this.wide = window.innerWidth >= 1024

      bind(this.$el, {
        // Collapsed on large screens only: a stashed drawer always shows its labels.
        [':data-collapsed']() {
          return (this.collapsed && this.wide) || null
        },

        ['x-resize.document']() {
          this.wide = window.innerWidth >= 1024
        },

        [`@${eventName('sidebar-collapse')}.window`](event) {
          if ((event.detail?.name ?? null) !== (name ?? null)) return

          this.collapsed = !this.collapsed
          setStoredText(key, this.collapsed ? '1' : '0')
          this._collapseTooltips()
          emit(window, eventName('sidebar-collapsed'), { name: name ?? null, collapsed: this.collapsed })
        }
      })

      this.$nextTick(() => {
        this._collapseTooltips()
        emit(window, eventName('sidebar-collapsed'), { name: name ?? null, collapsed: this.collapsed })
      })
    },

    // A collapsed sidebar shows only the icons: each nav item gets its name as tooltip, and loses it again.
    _collapseTooltips() {
      for (const item of this.$el.querySelectorAll(dataSelector('nav-item'))) {
        const own = item.hasAttribute(dataKey('sidebar-tooltip'))

        if (this.collapsed && !item.hasAttribute(dataKey('tooltip'))) {
          const label = item.getAttribute('aria-label') ?? item.textContent.trim()

          if (label) {
            item.setAttribute(dataKey('tooltip'), label)
            item.setAttribute(dataKey('tooltip-position'), 'right')
            item.setAttribute(dataKey('sidebar-tooltip'), '')
          }
        } else if (!this.collapsed && own) {
          item.removeAttribute(dataKey('tooltip'))
          item.removeAttribute(dataKey('tooltip-position'))
          item.removeAttribute(dataKey('sidebar-tooltip'))
        }
      }
    },

    close() {
      const wasOpened = this.isOpened()

      this.$el.removeAttribute('data-show-stashed-sidebar')
      _toggleable.close.call(this)
      this._dispatchState()

      if (wasOpened) this._focusBack()
    },

    // Centers the current page's link (data-current, set by wire:navigate links, or aria-current)
    // when it is out of view, scrolling the sidebar only, never the page.
    scrollToCurrent() {
      const link = this.$el.querySelector('[data-current], [aria-current="page"]')
      let box = link?.parentElement

      // The scrolling box: the sidebar itself, or the nav inside it when the nav is the one that scrolls.
      while (box && box !== this.$el && !this._scrolls(box)) box = box.parentElement

      if (!link || !box || !this._scrolls(box)) return

      const area = box.getBoundingClientRect()
      const rect = link.getBoundingClientRect()

      if (rect.top >= area.top && rect.bottom <= area.bottom) return

      box.scrollTop += rect.top - area.top - (box.clientHeight - rect.height) / 2
    },

    _scrolls(el) {
      return el.scrollHeight > el.clientHeight && /auto|scroll/.test(getComputedStyle(el).overflowY)
    },

    _saveScroll() {
      return [this.$el, ...this.$el.querySelectorAll('*')]
        .filter((el) => el.scrollTop > 0)
        .map((el) => [el, el.scrollTop])
    },

    _restoreScroll(saved) {
      saved.forEach(([el, top]) => (el.scrollTop = top))
    },

    _focusInside() {
      if (!stashable || this.screenLg) return

      this._returnFocus = document.activeElement

      this.$nextTick(() => {
        const first = Array.from(this.$el.querySelectorAll(FOCUSABLE)).find(
          (el) => isRendered(el) && (el.type !== 'radio' || el.checked || !el.name)
        )

        if (first) {
          first.focus({ preventScroll: true })
          return
        }

        if (!this.$el.hasAttribute('tabindex')) this.$el.setAttribute('tabindex', '-1')
        this.$el.focus()
      })
    },

    _focusBack() {
      if (!stashable || this.screenLg) return

      const active = document.activeElement

      if (active && active !== document.body && !this.$el.contains(active)) return

      const target =
        this._returnFocus?.isConnected && this._returnFocus !== document.body
          ? this._returnFocus
          : Array.from(
              document.querySelectorAll(
                `${dataSelector('sidebar-toggle', name ?? dataKey('sidebar-toggle'))} button, ${dataSelector('sidebar-toggle', name ?? dataKey('sidebar-toggle'))}`
              )
            ).find((el) => !this.$el.contains(el) && isRendered(el))

      this._returnFocus = null
      target?.focus?.()
    },

    _dispatchState() {
      emit(window, eventName('sidebar-state'), { name: name ?? null, opened: this.opened })
    },

    destroy() {
      if (sticky) {
        _sticky.destroy.call(this)
      }

      document.removeEventListener('livewire:navigating', this._onNavigating)
    }
  }
}
