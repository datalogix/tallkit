import {
  globalKey,
  dataSelector,
  bind,
  fadeOut,
  collapse,
  transitionDuration,
  PREFIX,
  dataKey,
  onLivewireMorphUpdating,
  hasLivewire,
  focusTargetOutside,
  refocus,
  emit,
  eventName
} from '../utils'

// What keepDismissed() keeps on a dismissed element, under keys no other script uses.
const DISMISSED_TEXT = Symbol(`${PREFIX}DismissedText`)
const DISMISSED_HTML = Symbol(`${PREFIX}DismissedHtml`)

let skippingDismissed = false

function keepDismissed(el) {
  el.hidden = true
  el.setAttribute(dataKey('dismissed'), '')
  el[DISMISSED_TEXT] = el.textContent

  if (skippingDismissed || !window.Livewire) return

  skippingDismissed = true

  onLivewireMorphUpdating(({ el: target, toEl, skip }) => {
    if (!target?.hasAttribute?.(dataKey('dismissed'))) return

    const html = toEl?.outerHTML ?? null

    if (target[DISMISSED_HTML] === undefined && toEl?.textContent === target[DISMISSED_TEXT]) {
      target[DISMISSED_HTML] = html
    }

    if (html !== null && html !== target[DISMISSED_HTML]) {
      target.removeAttribute(dataKey('dismissed'))
      target.hidden = false
      delete target[DISMISSED_HTML]
      delete target[DISMISSED_TEXT]

      emit(target, 'restored')

      return
    }

    skip()
  })
}

const DISMISSIBLE_KEY = globalKey('Dismissible')

function closestDismissible(el) {
  for (let node = el; node; node = node.parentElement) {
    if (node[DISMISSIBLE_KEY]) return node
  }

  return null
}

export function dismissible(animation) {
  return {
    cancelDismiss: null,
    isDismissing: false,
    _dismissTimeout: null,

    init() {
      this.$root[DISMISSIBLE_KEY] = true

      bind(this.$root, {
        ['@click']: (event) => {
          const trigger = event.target.closest?.(dataSelector('dismissible'))

          if (!trigger || !this.$root.contains(trigger)) return
          if (closestDismissible(trigger) !== this.$root) return

          event.preventDefault()
          event.stopPropagation()
          this.dismiss('manual')
        },

        [`@${eventName('dismiss')}`]: (e) => {
          const detail = e.detail || {}
          this.dismiss(detail.reason || 'programmatic')
        }
      })
    },

    beforeDismiss() {},

    dismiss(reason = 'programmatic') {
      if (this.isDismissing) return

      const event = emit(this.$root, 'before-dismiss', { reason }, { cancelable: true })

      if (event?.defaultPrevented) {
        return
      }

      this.isDismissing = true
      this.beforeDismiss()

      // A marked close button hands the focus to refocus(), which knows its siblings.
      const refocusing = this.$root.querySelector(dataSelector('refocus')) !== null
      const focusTarget =
        !refocusing && this.$root.contains(document.activeElement) ? focusTargetOutside(this.$root) : null

      this.cancelDismiss?.()
      this.cancelDismiss = null

      const onDone = () => {
        this.isDismissing = false
        this.cancelDismiss = null
        emit(this.$root, 'dismissed', { reason })

        focusTarget?.isConnected && focusTarget.focus({ preventScroll: true })

        if (!this.$root.isConnected) return

        if (hasLivewire() && this.$root.closest('[wire\\:id]')) {
          keepDismissed(this.$root)
        } else {
          this.$root.remove()
        }

        if (refocusing) refocus()
      }

      if (animation === 'fade') {
        this.cancelDismiss = fadeOut(this.$root, { onDone })
      } else if (animation === 'collapse') {
        this.cancelDismiss = collapse(this.$root, { onDone })
      } else {
        onDone()
      }

      if (this._dismissTimeout) {
        clearTimeout(this._dismissTimeout)
      }

      this._dismissTimeout = setTimeout(
        () => {
          this.isDismissing = false
          this._dismissTimeout = null
        },
        Math.max(transitionDuration(this.$root) * 1.5, 500)
      )
    },

    destroy() {
      this.cancelDismiss?.()
      this.cancelDismiss = null
      this.isDismissing = false

      if (this._dismissTimeout) {
        clearTimeout(this._dismissTimeout)
        this._dismissTimeout = null
      }
    }
  }
}
