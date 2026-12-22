import { dataKey, dataSelector, queryData, announce, bind, emit, keepAttributesOnMorph, copyText } from '../utils'
import { tooltip } from '../tooltip'

// tk:copyable: copies the target (by data-tallkit-copyable-target, else the field's control) and shows "Copied" for a
// moment; emits `copied`, or `failed` with `failedText` shown.
export function copyable({ failedText = null } = {}) {
  return {
    copied: false,
    timeout: null,
    _stopMorphHook: null,

    findTarget() {
      const targetId = this.$root.getAttribute(dataKey('copyable-target'))

      if (targetId) {
        const target = document.getElementById(targetId)

        if (target) {
          return target
        }
      }

      return (
        queryData(this.$el.closest(dataSelector('field-control')), 'control') ??
        queryData(this.$el.previousElementSibling, 'control') ??
        queryData(this.$el.parentElement?.previousElementSibling, 'control')
      )
    },

    init() {
      const target = this.findTarget()

      if (!target && !this.$el.hasAttribute(dataKey('copyable-content'))) {
        this.$el.remove()

        return
      }

      this._stopMorphHook = keepAttributesOnMorph(
        (el) => el === this.$el && this.timeout !== null,
        [dataKey('tooltip')]
      )

      bind(this.$el, {
        async ['@click']() {
          clearTimeout(this.timeout)
          tooltip.hide(this.$el)
          this.copied = false

          const content = this.$root.getAttribute(dataKey('copyable-content'))
          const currentTarget = content !== null ? null : this.findTarget()
          const text =
            content !== null
              ? content
              : currentTarget
                ? 'value' in currentTarget
                  ? currentTarget.value
                  : currentTarget.innerText
                : null
          const eventTarget = currentTarget ?? this.$root

          if (text === null || text === '' || !(await copyText(text, this.$el))) {
            emit(eventTarget, 'failed', {}, { bubbles: true })

            if (failedText) {
              tooltip.show(this.$el, failedText)
              announce(failedText)
              this.reset()
            }

            return
          }

          this.copied = true
          this.$nextTick(() => {
            tooltip.show(this.$el)
            announce(this.$el.getAttribute(dataKey('tooltip')))
          })

          emit(eventTarget, 'copied', {}, { bubbles: true })
          this.reset()
        }
      })
    },

    reset() {
      this.timeout = setTimeout(() => {
        tooltip.hide(this.$el)
        this.copied = false
        this.timeout = null
      }, 1500)
    },

    destroy() {
      this._stopMorphHook?.()
      clearTimeout(this.timeout)
      tooltip.hide(this.$el)
    }
  }
}
