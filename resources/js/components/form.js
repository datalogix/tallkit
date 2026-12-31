import { dataSelector, hasLivewire, isClientInvalid, onLivewireCommit, prefersReducedMotion } from '../utils'

export function form({
  action = null,
  focusError = null,
  clearErrorsOnSubmit = null,
  toast = null,
  errorMessage = null,
  successMessage = null
} = {}) {
  return {
    _stopCommits: null,

    init() {
      if (hasLivewire() && this.$el.closest('[wire\\:id]')) {
        this.watchLivewireCommits()
      } else if (focusError) {
        // After the widgets inside have run their own init (a tree's tab stop is set there).
        this.$nextTick(() => this.focusFirstInvalidField())
      }
    },

    watchLivewireCommits() {
      this._stopCommits = onLivewireCommit(({ component, commit, succeed }) => {
        if (component?.el !== this.$el && !component?.el?.contains(this.$el)) return

        if (!action || !(commit?.calls ?? []).some((call) => call.method === action)) return

        if (clearErrorsOnSubmit) {
          this.clearErrors()
        }

        succeed(({ snapshot }) => {
          if (!this.$el?.isConnected) return

          const id = this.$el?.getAttribute('id') ?? component?.el.getAttribute('wire:id') ?? undefined

          // A check made in the browser (a wrong typed date) is not the server's answer to the submit.
          const hasErrors =
            Object.keys(snapshot?.memo?.errors ?? {}).length > 0 ||
            Array.from(this.$el.querySelectorAll('[data-invalid], [aria-invalid="true"]')).some(
              (field) => !isClientInvalid(field)
            )

          if (hasErrors) {
            if ((toast === true || toast === 'error') && errorMessage) {
              this.$tallkit.toast().error({ message: errorMessage, id, duration: 3000 })
            }

            if (focusError) {
              this.focusFirstInvalidField()
            }

            return
          }

          if ((toast === true || toast === 'success') && successMessage) {
            this.$tallkit.toast().success({ message: successMessage, id, duration: 3000 })

            return
          }
        })
      })
    },

    clearErrors() {
      this.$el.querySelectorAll('[data-invalid], [aria-invalid="true"]').forEach((field) => {
        if (field._tallkitMarks) {
          field._tallkitMarks.server = false
          return
        }

        field.removeAttribute('data-invalid')
        field.removeAttribute('aria-invalid')
      })

      this.$el.querySelectorAll(`${dataSelector('error')}, ${dataSelector('error-group')}`).forEach((el) => {
        el.hidden = true
      })
    },

    focusFirstInvalidField() {
      const focusable =
        'input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), [contenteditable="true"], [tabindex]:not([tabindex="-1"])'
      const field = Array.from(this.$el.querySelectorAll('[data-invalid], [aria-invalid="true"]'))
        .map((marked) =>
          marked.matches(focusable)
            ? marked
            : (marked.querySelector(focusable) ??
              marked.closest(`${dataSelector('field-control')}, ${dataSelector('field')}`)?.querySelector(focusable))
        )
        .find(Boolean)

      if (!(field instanceof HTMLElement)) return

      field.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'center' })
      field.focus({ preventScroll: true })
    },

    destroy() {
      this._stopCommits?.()
    }
  }
}
