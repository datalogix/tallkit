// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { inputStepper } from '../../../resources/js/components/input-stepper'
import { dataKey } from '../../../resources/js/utils/naming'
import { fakeAlpine, html, mount, nestedScope } from '../alpine'

let data = null

function setup(attributes = '') {
  const root = html(`
    <div ${dataKey('field-control')}>
      <input type="number" ${dataKey('input')} ${attributes}>
      <span>
        <button ${dataKey('input-decrease')}></button>
        <button ${dataKey('input-increase')}></button>
      </span>
    </div>
  `)
  const input = root.querySelector('input')
  const [decrease, increase] = root.querySelectorAll('button')
  const events = []

  input.addEventListener('input', () => events.push('input'))
  input.addEventListener('change', () => events.push('change'))

  data = mount(inputStepper(), root.querySelector('span'))

  return { input, decrease, increase, events }
}

const press = (button) => button.dispatchEvent(new PointerEvent('pointerdown', { button: 0, bubbles: true }))
const release = () => window.dispatchEvent(new PointerEvent('pointerup'))
const key = (input, name, options = {}) => {
  const event = new KeyboardEvent('keydown', { key: name, cancelable: true, ...options })
  input.dispatchEvent(event)

  return event
}

beforeEach(() => {
  fakeAlpine()
  vi.useFakeTimers()
})

afterEach(() => {
  data?.destroy()
  vi.useRealTimers()
})

describe('inputStepper', () => {
  it('steps by the input step on a click from a screen reader', () => {
    const { input, increase, decrease, events } = setup('value="1.5" step="0.5"')

    increase.click()
    expect(input.value).toBe('2')
    decrease.click()
    decrease.click()
    expect(input.value).toBe('1')
    expect(events).toEqual(['input', 'change', 'input', 'change', 'input', 'change'])
  })

  it('repeats while a button is held and sends change once on release', () => {
    const { input, increase, events } = setup('value="0"')

    press(increase)
    expect(input.value).toBe('1')
    vi.advanceTimersByTime(399)
    expect(input.value).toBe('1')
    vi.advanceTimersByTime(1 + 60 * 3)
    expect(input.value).toBe('5')

    release()
    increase.click()
    vi.advanceTimersByTime(1000)
    expect(input.value).toBe('5')
    expect(events.filter((event) => event === 'change')).toHaveLength(1)
  })

  it('stops at max and disables the button there', () => {
    const { input, increase, decrease } = setup('value="8" max="10" min="0"')

    press(increase)
    vi.advanceTimersByTime(2000)
    release()
    expect(input.value).toBe('10')
    expect(increase.disabled).toBe(true)
    expect(decrease.disabled).toBe(false)
  })

  it('steps with the arrow and page keys, ten at a time with shift or a page key', () => {
    const { input } = setup('value="50"')

    expect(key(input, 'ArrowUp').defaultPrevented).toBe(true)
    expect(input.value).toBe('51')
    key(input, 'ArrowDown', { shiftKey: true })
    expect(input.value).toBe('41')
    key(input, 'PageUp')
    expect(input.value).toBe('51')
    key(input, 'PageDown')
    expect(input.value).toBe('41')
    expect(key(input, 'ArrowUp', { ctrlKey: true }).defaultPrevented).toBe(false)
    expect(key(input, 'Home').defaultPrevented).toBe(false)
    expect(input.value).toBe('41')
  })

  it('clamps a typed value into min and max on blur', () => {
    const { input, events } = setup('min="1" max="10"')

    input.value = '25'
    input.dispatchEvent(new Event('blur'))
    expect(input.value).toBe('10')
    expect(events).toEqual(['input', 'change'])

    input.value = ''
    input.dispatchEvent(new Event('blur'))
    expect(input.value).toBe('')
  })

  it('clamps before the listeners on the input see the change or the blur', () => {
    const { input } = setup('min="0" max="10"')
    const seen = []

    // Livewire's and Alpine's listeners sit on the input itself: they must read the clamped value.
    for (const type of ['input', 'change', 'blur'])
      input.addEventListener(type, () => seen.push(`${type}:${input.value}`))

    input.value = '150'
    input.dispatchEvent(new Event('input', { bubbles: true }))
    input.dispatchEvent(new Event('change', { bubbles: true }))
    input.dispatchEvent(new Event('blur'))
    expect(seen).toEqual(['input:150', 'input:10', 'change:10', 'blur:10'])

    seen.length = 0
    input.value = '-3'
    input.dispatchEvent(new Event('blur'))
    expect(seen).toEqual(['input:0', 'change:0', 'blur:0'])
  })

  it('follows a value set without an input event, as x-model does', () => {
    const { input, increase, decrease } = setup('value="5" min="0" max="10"')

    input.value = '10'
    expect(increase.disabled).toBe(true)
    input.value = '0'
    expect(decrease.disabled).toBe(true)
    expect(increase.disabled).toBe(false)

    data.destroy()
    expect(Object.getOwnPropertyDescriptor(input, 'value')).toBeUndefined()
    data = null
  })

  it('does nothing on a disabled or read-only input', () => {
    const { input, increase, decrease } = setup('value="3" readonly')

    increase.click()
    key(input, 'ArrowUp')
    input.value = '-5'
    input.dispatchEvent(new Event('blur'))
    expect(input.value).toBe('-5')
    expect(increase.disabled).toBe(true)
    expect(decrease.disabled).toBe(true)
  })

  it('starts outside a field control without failing', () => {
    const root = html('<span></span>')

    expect(() => mount(inputStepper(), root).destroy()).not.toThrow()
  })

  it('keeps two steppers in one parent x-data apart', () => {
    const form = {}
    const root = html(`
      <form>
        ${[1, 2]
          .map(
            (n) => `
              <div ${dataKey('field-control')}>
                <input type="number" id="n${n}" value="0" ${dataKey('input')}>
                <span>
                  <button ${dataKey('input-decrease')}></button>
                  <button ${dataKey('input-increase')}></button>
                </span>
              </div>
            `
          )
          .join('')}
      </form>
    `)
    const steppers = [...root.querySelectorAll('span')].map((span) => mount(nestedScope(inputStepper(), form), span))
    const [first, second] = root.querySelectorAll('input')

    root.querySelectorAll('[data-tallkit-input-increase]')[0].click()
    expect([first.value, second.value]).toEqual(['1', '0'])
    expect(Object.keys(form)).toEqual([])

    steppers.forEach((stepper) => stepper.destroy())
  })

  it('follows stepUp, stepDown and valueAsNumber', () => {
    const { input, increase, decrease } = setup('value="5" min="0" max="10"')

    input.stepUp(5)
    expect(increase.disabled).toBe(true)
    input.stepDown(10)
    expect(decrease.disabled).toBe(true)
    input.valueAsNumber = 4
    expect([increase.disabled, decrease.disabled]).toEqual([false, false])
  })

  it('follows a form reset', () => {
    const root = html(`
      <form>
        <div ${dataKey('field-control')}>
          <input type="number" value="10" max="10" ${dataKey('input')}>
          <span>
            <button ${dataKey('input-decrease')}></button>
            <button ${dataKey('input-increase')}></button>
          </span>
        </div>
      </form>
    `)
    const increase = root.querySelector(`[${dataKey('input-increase')}]`)

    data = mount(inputStepper(), root.querySelector('span'))
    increase.disabled = false
    root.querySelector(`[${dataKey('input-decrease')}]`).click()
    expect(increase.disabled).toBe(false)

    root.reset()
    vi.runAllTimers()
    expect(increase.disabled).toBe(true)
  })
})
