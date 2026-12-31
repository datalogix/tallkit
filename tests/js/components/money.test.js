// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { money } from '../../../resources/js/components/money'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => fakeAlpine())

describe('money', () => {
  it.each([
    ['1.234,5', '1.234,50'],
    ['1.234', '1.234,00'],
    ['1.234,56', '1.234,56'],
    ['', ''],
    ['-', '-']
  ])('pads %s to the precision on blur', (typed, shown) => {
    const input = html('<input>')
    const onInput = vi.fn()

    mount(money(), input)
    input.value = typed
    input.addEventListener('input', onInput)
    input.dispatchEvent(new Event('blur'))

    expect(input.value).toBe(shown)
    expect(onInput).toHaveBeenCalledTimes(typed === shown ? 0 : 1)
  })

  it('keeps the amount sent to Livewire as it was', () => {
    const input = html('<input>')
    const wire = { get: vi.fn(() => '1234.5'), set: vi.fn(), $watch: vi.fn() }
    const data = money({ model: 'price', modifiers: '.blur' })

    data.$wire = wire
    mount(data, input)
    input.value = '1.234,5'
    input.dispatchEvent(new Event('blur'))

    expect(input.value).toBe('1.234,50')
    expect(wire.set).not.toHaveBeenCalled()
  })
})
