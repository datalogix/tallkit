import { bind, setFieldChecked, findInField, focusLabelledTarget, hasLabelFocus, isRendered } from '../utils'

export function label() {
  return {
    init() {
      bind(this.$el, {
        ['@click']() {
          const target =
            this.$el.tagName.toLowerCase() === 'label' && this.$el.hasAttribute('for')
              ? document.getElementById(this.$el.getAttribute('for'))
              : null

          // The browser focuses a rendered target, and a hidden one that registered a focus handles the click itself.
          if (target && ((isRendered(target) && target.type !== 'hidden') || hasLabelFocus(target))) return

          if (focusLabelledTarget(this.$el)) return

          let control = findInField(this.$el.parentElement, 'control')

          if (
            control &&
            !control.matches(
              'input, select, textarea, [contenteditable=""], [contenteditable="true"], [role="textbox"]'
            )
          ) {
            control = control.querySelector(
              'input, select, textarea, [contenteditable=""], [contenteditable="true"], [role="textbox"]'
            )
          }

          if (!control) return

          const tag = control.tagName.toLowerCase()
          const type = control.getAttribute('type')?.toLowerCase()
          const isEditable = control.hasAttribute('contenteditable') || control.getAttribute('role') === 'textbox'
          const isReadOnly = control.hasAttribute('readonly') || control.getAttribute('aria-readonly') === 'true'
          const isDisabled = control.disabled

          if (type === 'checkbox') {
            if (!isDisabled && !isReadOnly) {
              setFieldChecked(control, !control.checked)
            }
            return
          }

          if (type === 'radio') {
            if (!isDisabled && !isReadOnly && !control.checked) {
              setFieldChecked(control, true)
            }
            return
          }

          if (
            (isEditable || ['input', 'select', 'textarea'].includes(tag)) &&
            typeof control.focus === 'function' &&
            !isDisabled
          ) {
            control.focus()
          }
        }
      })
    }
  }
}
