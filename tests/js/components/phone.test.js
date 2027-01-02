// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { phone } from '../../../resources/js/components/phone'
import { fakeAlpine, html, mount } from '../alpine'

const dials = { as: '1', gg: '44', gb: '44', pt: '351', us: '1', br: '55', kz: '7', ru: '7' }
const mains = { 1: 'us', 44: 'gb', 7: 'ru' }

function setup(options = {}) {
  const root = html('<form><div><input type="tel" name="phone"></div></form>').firstElementChild
  const data = phone({ dials, mains, country: 'br', ...options })
  const watchers = {}

  data.$watch = (key, callback) => (watchers[key] = callback)
  mount(data, root)

  // Alpine runs a watcher after each change; here each one is run by hand.
  const set = (key, next) => {
    data[key] = next
    watchers[key]?.(next)
  }

  return { data, root, set }
}

beforeEach(() => fakeAlpine())

describe('phone', () => {
  it('picks the main country of a shared calling code', () => {
    expect(setup({ value: '+12025550123' }).data.country).toBe('us')
    expect(setup({ value: '+447911123456' }).data.country).toBe('gb')
    expect(setup({ value: '+74951234567' }).data.country).toBe('ru')
    expect(setup({ value: '+447911123456', country: 'gg' }).data.country).toBe('gg')
  })

  it('reads a full number pasted in the box instead of doubling the calling code', () => {
    const { data, set } = setup()

    set('local', '+351 912 345 678')
    expect(data.country).toBe('pt')
    expect(data.local).toBe('912345678')

    set('local', '912345678')
    expect(data.compose()).toBe('+351912345678')
  })

  it('keeps a lone plus sign typed in the box', () => {
    const { data, set } = setup()

    set('local', '+')
    expect(data.local).toBe('+')
    expect(data.country).toBe('br')
  })

  it('brings back the first number and country on a form reset', async () => {
    const { data, root } = setup({ value: '+447911123456' })

    data.country = 'pt'
    data.local = '1'
    root.closest('form').dispatchEvent(new Event('reset'))
    await new Promise((done) => setTimeout(done))

    expect(data.country).toBe('gb')
    expect(data.local).toBe('7911123456')
  })
})

describe('phone wire:model', () => {
  function wired(modifiers) {
    const root = html('<form><div><input type="tel" name="phone"><select></select></div></form>').firstElementChild
    const wire = { get: vi.fn(() => null), set: vi.fn(), $watch: vi.fn(), $commit: vi.fn() }
    const data = phone({ dials, mains, country: 'br', model: 'phone', modifiers })

    data.$watch = () => {}
    data.$wire = wire
    mount(data, root)

    const input = root.querySelector('input')
    const type = (digits) => {
      data.local = digits
      data.value = data.compose()
      input.dispatchEvent(new Event('input', { bubbles: true }))
    }
    const leave = () => input.dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: null }))

    return { wire, root, type, leave }
  }

  it('sets the property only when the field is left with .blur', () => {
    const { wire, type, leave, root } = wired('.blur')

    type('11987654321')
    expect(wire.set).not.toHaveBeenCalled()

    root
      .querySelector('input')
      .dispatchEvent(new FocusEvent('focusout', { bubbles: true, relatedTarget: root.querySelector('select') }))
    expect(wire.set).not.toHaveBeenCalled()

    leave()
    expect(wire.set).toHaveBeenCalledWith('phone', '+5511987654321', false)
    expect(wire.$commit).not.toHaveBeenCalled()
  })

  it('sends the request when the field is left with .live.blur', () => {
    const { wire, type, leave } = wired('.live.blur')

    type('11987654321')
    expect(wire.set).toHaveBeenCalledWith('phone', '+5511987654321', false)
    expect(wire.$commit).not.toHaveBeenCalled()

    leave()
    expect(wire.$commit).toHaveBeenCalledTimes(1)
  })
})
