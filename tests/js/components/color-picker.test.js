// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { colorPicker } from '../../../resources/js/components/color-picker'
import { dataKey } from '../../../resources/js/utils/naming'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => fakeAlpine())

describe('colorPicker', () => {
  it('puts the native color input back on the value after a form reset', () => {
    vi.useFakeTimers()

    const root = html(`<form><div>
      <input type="hidden" name="c" value="#ff0000" ${dataKey('color-picker')}>
      <input type="color">
    </div></form>`).firstElementChild
    const data = colorPicker({ value: '#ff0000' })

    data.$watch = () => {}
    mount(data, root)

    const native = root.querySelector('input[type=color]')

    native.value = '#ff0000'
    root.closest('form').reset()
    vi.runAllTimers()

    expect(native.value).toBe('#ff0000')

    vi.useRealTimers()
  })
})
