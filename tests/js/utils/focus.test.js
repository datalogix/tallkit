// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { dataKey, watchScrollRegion } from '../../../resources/js/utils'

describe('watchScrollRegion', () => {
  const block = (scrollWidth, attributes = '') => {
    document.body.innerHTML = `<pre ${attributes}>code</pre>`
    const el = document.body.firstElementChild
    let width = scrollWidth

    Object.defineProperty(el, 'scrollWidth', { get: () => width })
    Object.defineProperty(el, 'clientWidth', { get: () => 100 })

    return { el, setWidth: (value) => (width = value) }
  }

  it('makes a block that scrolls sideways a named region the keyboard reaches, only while it scrolls', () => {
    const { el, setWidth } = block(300)
    const stop = watchScrollRegion(el, 'Code')

    expect([el.getAttribute('tabindex'), el.getAttribute('role'), el.getAttribute('aria-label')]).toEqual([
      '0',
      'region',
      'Code'
    ])

    setWidth(100)
    window.dispatchEvent(new Event('resize'))
    expect(el.hasAttribute('tabindex') || el.hasAttribute('role') || el.hasAttribute(dataKey('scroll-region'))).toBe(
      false
    )

    stop()
    setWidth(300)
    window.dispatchEvent(new Event('resize'))
    expect(el.hasAttribute('tabindex')).toBe(false)
  })

  it('leaves a block that fits, or one with its own tabindex, alone', () => {
    const fits = block(100).el
    watchScrollRegion(fits, 'Code')
    expect(fits.hasAttribute('tabindex')).toBe(false)

    const own = block(300, 'tabindex="-1"').el
    watchScrollRegion(own, 'Code')
    expect(own.getAttribute('tabindex')).toBe('-1')
    expect(own.hasAttribute('role')).toBe(false)
  })
})
