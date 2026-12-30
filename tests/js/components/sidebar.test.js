// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { sidebar } from '../../../resources/js/components/sidebar'
import { dataKey } from '../../../resources/js/utils'
import { html } from '../alpine'

describe('sidebar collapsed tooltips', () => {
  it('open on the inline end side, so they follow the reading direction', () => {
    const root = html('<div><a data-tallkit-nav-item href="/a">Home</a></div>')
    const data = Object.assign(sidebar({ collapsible: true }), { $el: root, collapsed: true })

    data._collapseTooltips()

    const item = root.querySelector('a')
    expect(item.getAttribute(dataKey('tooltip'))).toBe('Home')
    expect(item.getAttribute(dataKey('tooltip-position'))).toBe('end')
  })
})
