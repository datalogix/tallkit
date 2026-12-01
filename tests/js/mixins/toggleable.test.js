// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import { toggleable } from '../../../resources/js/mixins/toggleable'
import { html, mount } from '../alpine'

function setup(opened) {
  const root = html('<div></div>')
  const events = vi.fn()

  root.addEventListener('opened', events)
  root.addEventListener('closed', events)

  return { data: mount(toggleable(), root, opened), events }
}

describe('toggleable', () => {
  it('starts closed unless told otherwise', () => {
    expect(setup().data.isClosed()).toBe(true)
    expect(setup(1).data.isOpened()).toBe(true)
  })

  it('opens, closes and toggles', () => {
    const { data } = setup()

    data.open()
    expect(data.isOpened()).toBe(true)

    data.close()
    expect(data.isClosed()).toBe(true)

    data.toggle()
    expect(data.isOpened()).toBe(true)

    data.toggle()
    expect(data.isClosed()).toBe(true)
  })

  it('emits opened and closed only on change', () => {
    const { data, events } = setup()

    data.open()
    data.open()
    data.close()
    data.close()

    expect(events.mock.calls.map(([e]) => e.type)).toEqual(['opened', 'closed'])
  })

  it('passes toggle arguments to open and close', () => {
    const { data } = setup()

    data.open = vi.fn()
    data.toggle('a', 1)

    expect(data.open).toHaveBeenCalledWith('a', 1)
  })
})
