import { bind, setFieldChecked, findInField } from '../utils'

// tk:label: a click focuses the field's control when the label isn't tied to it by `for` (a custom control,
// a contenteditable).
export function label() {
  return {
    init() {
      bind(this.$el, {
        ['@click']() {
          if (
            this.$el.tagName.toLowerCase() === 'label' &&
            this.$el.hasAttribute('for') &&
            document.getElementById(this.$el.getAttribute('for'))
          )
            return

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
