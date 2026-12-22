import { dataKey, dataSelector, queryAllData } from './naming'

let guarding = false

// Internal: once a form is submitted, disables its loading submit buttons (data-tallkit-button-loading) for up to 10s
// so it isn't sent twice; not for a form or submitter with data-tallkit-allow-resubmit or another target. Restored
// when the page comes back from the back/forward cache. Once per page.
export function guardFormResubmit() {
  if (guarding) return

  guarding = true

  document.addEventListener('submit', (event) => {
    const form = event.target

    setTimeout(() => {
      if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return

      const target = event.submitter?.getAttribute('formtarget') || form.getAttribute('target')
      if (
        (target && target !== '_self') ||
        form.hasAttribute(dataKey('allow-resubmit')) ||
        event.submitter?.hasAttribute(dataKey('allow-resubmit'))
      )
        return

      const buttons = [...form.elements].filter((el) =>
        el.matches(`button[type=submit]${dataSelector('button-loading')}:not([disabled])`)
      )

      for (const button of buttons) {
        button.disabled = true
        button.setAttribute(dataKey('submitting'), '')
      }

      setTimeout(() => {
        for (const button of buttons) {
          if (!button.hasAttribute(dataKey('submitting'))) continue

          button.disabled = false
          button.removeAttribute(dataKey('submitting'))
        }
      }, 10000)
    })
  })

  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return

    for (const button of queryAllData(document, 'submitting')) {
      button.disabled = false
      button.removeAttribute(dataKey('submitting'))
    }
  })
}

let guardingLoading = false

// Internal: stops clicks on aria-disabled buttons, on loading buttons while Livewire's wire:loading.attr is on them,
// and on checkboxes and radios inside [readonly], which HTML doesn't stop. Once per page.
export function guardLoadingButtons() {
  if (guardingLoading) return

  guardingLoading = true

  document.addEventListener(
    'click',
    (event) => {
      // HTML ignores readonly on checkboxes and radios: a canceled click leaves them as they were.
      if (event.target?.matches?.('input:is([type=checkbox], [type=radio])') && event.target.closest('[readonly]')) {
        event.preventDefault()
        return
      }

      if (event.target?.closest?.(`${dataSelector('button')}[aria-disabled=true]`)) {
        event.preventDefault()
        event.stopImmediatePropagation()
        return
      }

      const button = event.target?.closest?.(`${dataSelector('button')}${dataSelector('button-loading')}`)

      if (!button || !button.hasAttribute('wire:loading.attr')) return

      event.preventDefault()
      event.stopImmediatePropagation()
    },
    true
  )
}
