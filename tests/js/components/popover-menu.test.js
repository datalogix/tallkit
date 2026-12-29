// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { popover } from '../../../resources/js/components/popover'
import { html } from '../alpine'

const sync = (markup) => {
  const root = html(markup)
  const data = Object.assign(popover({ mode: 'dropdown' }), {
    $root: root,
    trigger: root.firstElementChild,
    ariaTrigger: root.firstElementChild,
    popoverElement: root.lastElementChild
  })

  data.syncPopoverTrigger()

  return { root, data, trigger: root.firstElementChild, panel: root.lastElementChild }
}

describe('popover menu name', () => {
  it('names a menu by the button that opens it, giving the button an id', () => {
    const { trigger, panel } = sync('<div><button>Options</button><div popover role="menu"></div></div>')

    expect(trigger.id).not.toBe('')
    expect(panel.getAttribute('aria-labelledby')).toBe(trigger.id)
  })

  it('keeps the id the button has, and follows it when it changes', () => {
    const { trigger, panel, data } = sync(
      '<div><button id="opts">Options</button><div popover role="menu"></div></div>'
    )

    expect(panel.getAttribute('aria-labelledby')).toBe('opts')

    trigger.id = 'other'
    data.syncPopoverTrigger()

    expect(panel.getAttribute('aria-labelledby')).toBe('other')
  })

  it('names a menu inside the panel too', () => {
    const { trigger, root } = sync(
      '<div><button id="opts">Options</button><div popover><div role="menu"></div></div></div>'
    )

    expect(root.querySelector('[role=menu]').getAttribute('aria-labelledby')).toBe(trigger.id)
  })

  it('leaves a menu that has a name of its own, and a panel that is no menu', () => {
    expect(
      sync(
        '<div><button id="a">A</button><div popover role="menu" aria-label="Actions"></div></div>'
      ).panel.hasAttribute('aria-labelledby')
    ).toBe(false)
    expect(
      sync(
        '<div><button id="a">A</button><div popover role="menu" aria-labelledby="title"></div></div>'
      ).panel.getAttribute('aria-labelledby')
    ).toBe('title')
    expect(
      sync('<div><button id="a">A</button><div popover role="dialog"></div></div>').panel.hasAttribute(
        'aria-labelledby'
      )
    ).toBe(false)
  })
})
