import { dataKey, dataSelector, bind, bindShortcut, isEscapeHandled, isRendered, emit, eventName } from '../utils'

export function modal({ name = null, dismissible = null, persist = null, shortcut = null, open = false } = {}) {
  return {
    init() {
      const dialog = this.$el
      const gutter = dataKey('modal-gutter')

      let opener = null

      const showModal = () => {
        const root = document.documentElement

        opener = document.activeElement
        root.toggleAttribute(gutter, root.scrollHeight > root.clientHeight)
        dialog.showModal()
      }

      bind(dialog, {
        [`@${eventName('modal-show')}.document`](event) {
          if (event.detail.name === name && (!event.detail.scope || event.detail.scope === this.$wire?.id)) showModal()
        },

        [`@${eventName('modal-close')}.document`](event) {
          if (
            !event.detail.name ||
            (event.detail.name === name && (!event.detail.scope || event.detail.scope === this.$wire?.id))
          )
            dialog.close()
        }
      })

      const fromInnerModal = (event) => event.target instanceof Element && event.target.closest('dialog') !== dialog

      let pressedOn = null

      const handleCloseAttempt = (event, checkTarget = true) => {
        if (checkTarget) {
          const target = event.target
          const started = pressedOn

          pressedOn = null

          if (target !== dialog || started !== dialog) {
            return
          }
        }

        event.preventDefault()

        if (persist) {
          const persistAnimation = typeof persist === 'string' ? persist : 'tallkit-tilt-shaking'
          dialog.classList.remove(persistAnimation)
          if (!dialog.contains(document.activeElement)) dialog.focus()

          this.$nextTick(() => dialog.classList.add(persistAnimation))

          return
        }

        if (dismissible === false) {
          return
        }

        dialog.close()
      }

      bind(dialog, {
        ['@toggle'](event) {
          if (event.newState === 'open') {
            const autofocus = Array.from(dialog.querySelectorAll('[autofocus]')).find(
              (el) => el.closest('dialog') === dialog
            )
            const title = dialog.getAttribute('aria-labelledby')
              ? document.getElementById(dialog.getAttribute('aria-labelledby'))
              : null
            const start = autofocus ?? (title && dialog.contains(title) ? title : dialog)

            if (!autofocus && !start.hasAttribute('tabindex')) {
              start.setAttribute('tabindex', '-1')
              start.style.outline = 'none'
            }

            start.focus()
            emit(dialog, 'opened', { name })
          }

          if (event.newState === 'closed') {
            if (!document.querySelector('dialog[open]:modal')) document.documentElement.removeAttribute(gutter)

            emit(dialog, 'closed', { name })
          }
        },

        ['@close']() {
          if (
            opener &&
            !isRendered(opener) &&
            (!document.activeElement ||
              document.activeElement === document.body ||
              dialog.contains(document.activeElement))
          ) {
            for (
              let owner = opener.closest(dataSelector('dropdown'));
              owner;
              owner = owner.parentElement?.closest(dataSelector('dropdown'))
            ) {
              const trigger = window.Alpine.$data(owner).ariaTrigger

              if (trigger && isRendered(trigger)) {
                trigger.focus()
                break
              }
            }
          }

          opener = null
        },

        ['@pointerdown'](event) {
          pressedOn = event.target
        },

        ['@click'](event) {
          if (fromInnerModal(event)) return

          if (event.target.closest(`${dataSelector('modal-close')},${dataSelector('modal-auto-close')}`)) {
            dialog.close()
            return
          }

          handleCloseAttempt(event)
        },

        ['@keydown.escape'](event) {
          if (event.defaultPrevented) return

          event.preventDefault()

          // A tooltip inside the dialog doesn't use up the Escape; a nested dropdown or listbox does.
          if (fromInnerModal(event) || isEscapeHandled(event, dialog)) return

          // The Escape closed a tooltip: a modal that can't close has nothing to signal.
          if ((persist || dismissible === false) && isEscapeHandled(event)) return

          handleCloseAttempt(event, false)
        },

        ['@cancel'](event) {
          if (event.target !== dialog) return

          handleCloseAttempt(event, false)
        }
      })

      if (shortcut) {
        bindShortcut(dialog, shortcut, () => this.$dispatch(eventName('modal-show'), { name }))
      }

      if (open) this.$nextTick(() => dialog.isConnected && !dialog.open && showModal())
    },

    show() {
      this.$dispatch(eventName('modal-show'), { name })
    },

    close() {
      this.$dispatch(eventName('modal-close'), { name })
    }
  }
}
