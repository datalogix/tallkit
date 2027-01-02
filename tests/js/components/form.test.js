// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { form } from '../../../resources/js/components/form'
import { markInvalid } from '../../../resources/js/utils/field'
import { html } from '../alpine'

describe('form', () => {
  it('focuses the first invalid field on load once the widgets inside it are initialized', () => {
    const root = html('<form><ul role="tree" aria-invalid="true"><li role="treeitem" tabindex="-1">A</li></ul></form>')
    const ticks = []
    const data = Object.assign(form({ focusError: true }), {
      $root: root,
      $el: root,
      $nextTick: (callback) => ticks.push(callback)
    })

    data.init()

    // The tree gives its current item the tab stop in its own init, which runs after the form's.
    const item = root.querySelector('li')
    item.setAttribute('tabindex', '0')
    item.scrollIntoView = () => {}
    ticks.forEach((callback) => callback())

    expect(document.activeElement).toBe(item)
  })

  describe('inside Livewire', () => {
    afterEach(() => delete window.Livewire)

    const submit = (markup) => {
      let commit

      window.Livewire = { hook: vi.fn((name, handler) => (name === 'commit' && (commit = handler)) || (() => {})) }

      const root = html(`<div wire:id="c1"><form>${markup}</form></div>`)
      const el = root.querySelector('form')
      const toasts = []
      const data = Object.assign(
        form({
          action: 'save',
          toast: true,
          errorMessage: 'Error',
          successMessage: 'Saved',
          clearErrorsOnSubmit: true
        }),
        {
          $root: el,
          $el: el,
          $nextTick: (callback) => callback(),
          $tallkit: {
            toast: () => ({ error: () => toasts.push('error'), success: () => toasts.push('success') })
          }
        }
      )

      data.init()

      return {
        el,
        toasts,
        run: (morph = () => {}) =>
          commit({
            component: { el: root },
            commit: { calls: [{ method: 'save' }] },
            succeed: (callback) => {
              morph()
              callback({ snapshot: { memo: { errors: {} } } })
            }
          })
      }
    }

    it('counts only server errors after a submit, keeping the marks made in the browser', () => {
      const { el, toasts, run } = submit('<input id="typed"><input id="server" aria-invalid="true" data-invalid>')
      const typed = el.querySelector('#typed')

      markInvalid(typed, 'typed')
      run()

      expect(toasts).toEqual(['success'])
      expect(typed.getAttribute('aria-invalid')).toBe('true')
      expect(el.querySelector('#server').hasAttribute('aria-invalid')).toBe(false)
    })

    it('still reports an error the server marked, also on a field marked in the browser', () => {
      const { el, toasts, run } = submit('<input>')
      const input = el.querySelector('input')

      markInvalid(input, 'typed')
      run(() => (input._tallkitMarks.server = true))
      expect(toasts).toEqual(['error'])
    })
  })
})
