// @vitest-environment happy-dom
import { beforeAll, describe, expect, it, vi } from 'vitest'
import { guardLoadingButtons } from '../../../resources/js/utils/submit'

beforeAll(() => guardLoadingButtons())

const render = (markup) => {
  document.body.innerHTML = markup
  return document.body.querySelector('input')
}

describe('readonly checkboxes and radios', () => {
  it.each(['checkbox', 'radio'])('keeps a readonly %s unchanged and fires no change', (type) => {
    const input = render(`<input type="${type}" name="a" readonly>`)
    const change = vi.fn()
    input.addEventListener('change', change)

    input.click()

    expect(input.checked).toBe(false)
    expect(change).not.toHaveBeenCalled()
  })

  it('keeps a readonly checkbox unchanged when its label is clicked', () => {
    const input = render('<label><input type="checkbox" checked readonly> A</label>')

    document.body.querySelector('label').click()

    expect(input.checked).toBe(true)
  })

  it('keeps the options of a readonly group unchanged', () => {
    const input = render('<fieldset readonly><input type="radio" name="g" value="a"></fieldset>')

    input.click()

    expect(input.checked).toBe(false)
  })

  it('still toggles a checkbox without readonly', () => {
    const input = render('<input type="checkbox">')

    input.click()

    expect(input.checked).toBe(true)
  })
})
