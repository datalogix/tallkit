// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { datePicker } from '../../../resources/js/components/date-picker'
import { timePicker } from '../../../resources/js/components/time-picker'
import { dataKey } from '../../../resources/js/utils/naming'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => {
  fakeAlpine()
  vi.useFakeTimers()
})

afterEach(() => vi.useRealTimers())

function picker(factory, key, value = '') {
  const root = html(`<form><div>
    <div ${dataKey('field-control')}>
      <input type="hidden" name="v" value="${value}" ${dataKey(key)}>
      <input type="text" ${dataKey('input')} ${dataKey('control')}>
    </div>
  </div></form>`).firstElementChild
  const data = factory({ trigger: 'input', locale: 'en-US' })

  data.$watch = () => {}
  mount(data, root)

  return { root, data, input: root.querySelector(`[${dataKey('input')}]`) }
}

describe.each([
  ['datePicker', datePicker, 'date-picker', '99/99/9999', 'Enter a valid date.'],
  ['timePicker', timePicker, 'time-picker', '99:99', 'Enter a valid time.']
])('%s typed error', (name, factory, key, wrong, message) => {
  const typeWrong = ({ data, input }) => {
    data.typing = true
    data.typed = wrong
    input.value = wrong
    data.confirmTyped()
  }

  it('goes away on a form reset', () => {
    const scene = picker(factory, key)

    typeWrong(scene)
    expect(scene.input.validationMessage).toBe(message)
    expect(scene.input.getAttribute('aria-invalid')).toBe('true')

    scene.root.closest('form').reset()
    vi.runAllTimers()

    expect(scene.input.validationMessage).toBe('')
    expect(scene.input.hasAttribute('aria-invalid')).toBe(false)
    expect(scene.data.typed).toBe('')
    expect(scene.data.typing).toBe(false)
    expect(scene.root.closest('form').checkValidity()).toBe(true)
  })

  it('goes away on clear, even called from a clear button scope', () => {
    const scene = picker(factory, key)

    typeWrong(scene)
    scene.data.$root = document.createElement('button')
    scene.data.clear()

    expect(scene.input.validationMessage).toBe('')
    expect(scene.input.value).toBe('')
  })

  it('goes away when the value is set again from outside, unless the field is being typed in', () => {
    const scene = picker(factory, key)

    typeWrong(scene)
    scene.data.typing = true
    scene.data.onExternalValue()
    expect(scene.input.validationMessage).toBe(message)

    scene.data.typing = false
    scene.data.onExternalValue()
    expect(scene.input.validationMessage).toBe('')
  })
})

describe.each([
  ['datePicker', datePicker, 'date-picker'],
  ['timePicker', timePicker, 'time-picker']
])('%s grid', (name, factory, key) => {
  it('is built on the first open only', () => {
    const { data } = picker(factory, key)

    expect(data.rendered).toBe(false)
    data.open(false)
    expect(data.rendered).toBe(true)
  })
})

describe('calendar tab stop', () => {
  it('is worked out once for the grid, and only once it is built', async () => {
    const { calendar } = await import('../../../resources/js/components/calendar')
    const root = html(`<div><input type="hidden" ${dataKey('calendar-field')}></div>`)
    const shown = calendar({ value: '2026-03-10' })

    shown.$watch = () => {}
    mount(shown, root)

    expect(shown.tabbable).toBe('2026-03-10')
    expect(window.Alpine.effect).toHaveBeenCalledTimes(1)

    const { data } = picker(datePicker, 'date-picker', '2026-03-10')

    expect(data.tabbable).toBe(null)
  })
})
