// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { dismissible } from '../../../resources/js/mixins/dismissible'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => {
  vi.useFakeTimers()
  fakeAlpine()
})

afterEach(() => {
  vi.useRealTimers()
  vi.restoreAllMocks()
  delete window.Alpine
  delete window.Livewire
})

function setup(markup = '<div><button data-tallkit-dismissible>x</button></div>', animation) {
  const root = html(markup)
  const data = mount(dismissible(animation), root)
  const events = []

  root.addEventListener('before-dismiss', (e) => events.push(['before-dismiss', e.detail.reason]))
  root.addEventListener('dismissed', (e) => events.push(['dismissed', e.detail.reason]))

  return { root, data, events }
}

describe('dismissible', () => {
  it('removes itself when a dismiss trigger is clicked', () => {
    const { root, events } = setup()

    root.querySelector('button').click()

    expect(root.isConnected).toBe(false)
    expect(events).toEqual([
      ['before-dismiss', 'manual'],
      ['dismissed', 'manual']
    ])
  })

  it('ignores clicks outside a trigger', () => {
    const { root } = setup('<div><span>text</span></div>')

    root.querySelector('span').click()

    expect(root.isConnected).toBe(true)
  })

  it('leaves the trigger of a nested dismissible to it', () => {
    const { root } = setup('<div><section><button data-tallkit-dismissible>x</button></section></div>')
    const inner = root.querySelector('section')

    mount(dismissible(), inner)
    inner.querySelector('button').click()

    expect(inner.isConnected).toBe(false)
    expect(root.isConnected).toBe(true)
  })

  it('dismisses on the dismiss event with its reason', () => {
    const { root, events } = setup()

    root.dispatchEvent(new CustomEvent('tallkit:dismiss', { detail: { reason: 'timeout' } }))
    expect(events.at(-1)).toEqual(['dismissed', 'timeout'])

    const other = setup()
    other.root.dispatchEvent(new CustomEvent('tallkit:dismiss'))
    expect(other.events.at(-1)).toEqual(['dismissed', 'programmatic'])
  })

  it('stays when before-dismiss is cancelled', () => {
    const { root, data } = setup()

    root.addEventListener('before-dismiss', (e) => e.preventDefault())
    data.dismiss()

    expect(root.isConnected).toBe(true)
    expect(data.isDismissing).toBe(false)
  })

  it('waits for the fade before removing and ignores a second dismiss', () => {
    vi.spyOn(window, 'getComputedStyle').mockReturnValue({ transitionDuration: '0.3s', transitionDelay: '0s' })

    const { root, data, events } = setup('<div></div>', 'fade')

    data.beforeDismiss = vi.fn()
    data.dismiss()
    data.dismiss()

    expect(data.beforeDismiss).toHaveBeenCalledOnce()
    expect(data.isDismissing).toBe(true)

    expect(root.isConnected).toBe(true)

    vi.advanceTimersByTime(500)
    expect(root.isConnected).toBe(false)
    expect(data.isDismissing).toBe(false)
    expect(events.filter(([name]) => name === 'dismissed')).toHaveLength(1)
  })

  it('hides instead of removing inside a Livewire component', () => {
    window.Livewire = { hook: vi.fn() }

    const wire = html('<div wire:id="1"><div></div></div>')
    const root = wire.firstElementChild

    mount(dismissible(), root).dismiss()

    expect(root.isConnected).toBe(true)
    expect(root.hidden).toBe(true)
    expect(root.hasAttribute('data-tallkit-dismissed')).toBe(true)
  })

  it('moves focus out of the dismissed element', () => {
    vi.spyOn(HTMLElement.prototype, 'getClientRects').mockReturnValue([{}])

    const wrapper = html('<div><div><button data-tallkit-dismissible>x</button></div><a href="#">next</a></div>')
    const root = wrapper.firstElementChild
    const next = wrapper.querySelector('a')
    const trigger = root.querySelector('button')

    mount(dismissible(), root)
    trigger.focus()
    trigger.click()

    expect(document.activeElement).toBe(next)
  })

  it('clears pending work on destroy', () => {
    const { data } = setup('<div></div>', 'collapse')
    const cancel = vi.fn()

    data.dismiss()
    data.cancelDismiss = cancel
    data.destroy()

    expect(cancel).toHaveBeenCalledOnce()
    expect(data.isDismissing).toBe(false)
    expect(data._dismissTimeout).toBeNull()
  })
})
