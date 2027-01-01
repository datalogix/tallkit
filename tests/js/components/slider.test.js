// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { slider } from '../../../resources/js/components/slider'

describe('slider', () => {
  it('reads a readonly slider from aria-readonly', () => {
    const data = slider()
    data.input = Object.assign(document.createElement('input'), { type: 'range' })

    expect(data.isReadonly()).toBe(false)

    data.input.setAttribute('aria-readonly', 'true')
    expect(data.isReadonly()).toBe(true)
  })
})
