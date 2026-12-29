// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { form } from '../../../resources/js/components/form'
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
})
