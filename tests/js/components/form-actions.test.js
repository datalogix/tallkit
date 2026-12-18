// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { formActions } from '../../../resources/js/components/form-actions'
import { html, mount } from '../alpine'

let observe = null

beforeEach(() => {
  window.IntersectionObserver = vi.fn(function (callback) {
    observe = callback
    this.observe = vi.fn()
    this.disconnect = vi.fn()
  })
})

afterEach(() => {
  delete window.IntersectionObserver
  observe = null
})

const rect = (top, bottom) => ({ top, bottom })

function setup() {
  const form = html('<form><input id="field"><div id="bar"></div></form>')
  const bar = form.querySelector('#bar')
  const data = mount(formActions(), bar)

  return { form, bar, field: form.querySelector('#field'), data }
}

function stick(ratio, bottom) {
  observe([{ intersectionRatio: ratio, boundingClientRect: rect(bottom - 60, bottom), rootBounds: rect(0, 800) }])
}

describe('formActions', () => {
  it('is stuck only while its place is below the screen', () => {
    const { bar, data } = setup()

    stick(0.98, 801)
    expect(data.stuck).toBe(true)
    expect(bar.hasAttribute('data-stuck')).toBe(true)

    stick(1, 700)
    expect(bar.hasAttribute('data-stuck')).toBe(false)

    // Scrolled past the top edge: not fully visible, but not stuck to the bottom.
    stick(0.5, 30)
    expect(bar.hasAttribute('data-stuck')).toBe(false)
  })

  it('scrolls a field focused under the stuck bar above it', () => {
    const { bar, field } = setup()
    field.getBoundingClientRect = () => rect(760, 790)
    bar.getBoundingClientRect = () => rect(740, 801)
    field.scrollIntoView = vi.fn(() => expect(field.style.scrollMarginBottom).not.toBe(''))

    stick(0.98, 801)
    field.dispatchEvent(new FocusEvent('focusin', { bubbles: true }))

    expect(field.scrollIntoView).toHaveBeenCalledWith({ block: 'nearest' })
    expect(field.style.scrollMarginBottom).toBe('')
  })

  it('leaves a focused field alone when the bar is not stuck or does not cover it', () => {
    const { bar, field } = setup()
    field.getBoundingClientRect = () => rect(600, 640)
    bar.getBoundingClientRect = () => rect(740, 801)
    field.scrollIntoView = vi.fn()

    field.dispatchEvent(new FocusEvent('focusin', { bubbles: true }))
    stick(0.98, 801)
    field.dispatchEvent(new FocusEvent('focusin', { bubbles: true }))

    expect(field.scrollIntoView).not.toHaveBeenCalled()
  })

  it('stops listening when destroyed', () => {
    const { field, data } = setup()
    field.scrollIntoView = vi.fn()

    data.destroy()
    stick(0.98, 801)
    field.getBoundingClientRect = () => rect(760, 790)
    field.dispatchEvent(new FocusEvent('focusin', { bubbles: true }))

    expect(data._intersectionObserver.disconnect).toHaveBeenCalled()
    expect(field.scrollIntoView).not.toHaveBeenCalled()
  })
})
