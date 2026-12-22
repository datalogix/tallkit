import { dataSelector, hasLivewire, onLivewireCommit, prefersReducedMotion } from '../utils'

// tk:form: after a Livewire call of `action`, shows the success or error toast, focuses the first invalid field with
// focusError and clears the old errors first with clearErrorsOnSubmit; without Livewire, focusError on load only.
export function form({
  action = null,
  focusError = null,
  clearErrorsOnSubmit = null,
  toast = null,
  errorMessage = null,
  successMessage = null
} = {}) {
  return {
    livewireCommitCleanup: null,

    init() {
      if (hasLivewire() && this.$el.closest('[wire\\:id]')) {
        this.watchLivewireCommits()
      } else if (focusError) {
        this.focusFirstInvalidField()
      }
    },

    watchLivewireCommits() {
      this.livewireCommitCleanup = onLivewireCommit(({ component, commit, succeed }) => {
        if (component?.el !== this.$el && !component?.el?.contains(this.$el)) return

        if (!action || !(commit?.calls ?? []).some((call) => call.method === action)) return

        if (clearErrorsOnSubmit) {
          this.clearErrors()
        }

        succeed(({ snapshot }) => {
          if (!this.$el?.isConnected) return

          const id = this.$el?.getAttribute('id') ?? component?.el.getAttribute('wire:id') ?? undefined

          const hasErrors =
            Object.keys(snapshot?.memo?.errors ?? {}).length > 0 ||
            !!this.$el.querySelector('[data-invalid], [aria-invalid="true"]')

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
      this.livewireCommitCleanup?.()
    }
  }
}
