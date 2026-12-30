// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { rating } from '../../../resources/js/components/rating'
import { html, mount } from '../alpine'

function setup(clearable = true) {
  const root = html(
    `<fieldset>${[1, 2, 3]
      .map((star) => `<label><input type="radio" name="score" value="${star}" ${star === 2 ? 'checked' : ''}></label>`)
      .join('')}</fieldset>`
  )
  const changes = []

  root.addEventListener('change', () => changes.push(root.querySelector('input:checked')?.value ?? null))
  mount(rating({ clearable }), root)

  const press = (value, key) => {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true })
    root.querySelector(`input[value="${value}"]`).dispatchEvent(event)

    return event
  }

  return { root, changes, press, checked: () => root.querySelector('input:checked')?.value ?? null }
}

describe('rating', () => {
  it('clears with Space on the checked star', () => {
    const { press, checked, changes } = setup()

    expect(press(1, ' ').defaultPrevented).toBe(false)
    expect(checked()).toBe('2')
    expect(press(2, ' ').defaultPrevented).toBe(true)
    expect(checked()).toBe(null)
    expect(changes).toEqual([null])
  })

  it('clears with Delete or Backspace', () => {
    const { press, checked } = setup()

    press(2, 'Delete')
    expect(checked()).toBe(null)

    const other = setup()

    other.press(2, 'Backspace')
    expect(other.checked()).toBe(null)
  })

  it('leaves the keys alone without clearable', () => {
    const { press, checked } = setup(false)

    press(2, 'Delete')
    press(2, ' ')
    expect(checked()).toBe('2')
  })
})
