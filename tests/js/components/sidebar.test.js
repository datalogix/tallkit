// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { sidebar } from '../../../resources/js/components/sidebar'
import { dataKey } from '../../../resources/js/utils'
import { fakeAlpine, html, mount } from '../alpine'

describe('sidebar collapsed tooltips', () => {
  it('open on the inline end side, so they follow the reading direction', () => {
    const root = html('<div><a data-tallkit-nav-item href="/a">Home</a></div>')
    const data = Object.assign(sidebar({ collapsible: true }), { $el: root, collapsed: true })

    data._collapseTooltips()

    const item = root.querySelector('a')
    expect(item.getAttribute(dataKey('tooltip'))).toBe('Home')
    expect(item.getAttribute(dataKey('tooltip-position'))).toBe('end')
  })

  it('show the visible text, without the screen reader only hints', () => {
    const root = html(
      '<div><a data-tallkit-nav-item href="/a" target="_blank"><span>Docs</span>\n  <span class="sr-only">(opens in a new tab)</span></a></div>'
    )
    const data = Object.assign(sidebar({ collapsible: true }), { $el: root, collapsed: true })

    data._collapseTooltips()

    expect(root.querySelector('a').getAttribute(dataKey('tooltip'))).toBe('Docs')
  })
})

describe('sidebar drawer', () => {
  const setup = (attributes = '') => {
    window.innerWidth = 390
    const alpine = fakeAlpine()
    html(
      `<div><header id="top"><button id="toggle"></button></header><div data-tallkit-sidebar-backdrop></div><div id="sb" ${attributes}><a href="/a">A</a></div><main id="main"></main></div>`
    )
    const el = document.getElementById('sb')
    const data = mount(sidebar({ stashable: true, label: 'Sidebar' }), el)
    const read = (key) => alpine.binding(el, key)?.call(data)

    return { el, data, read }
  }

  it('is a named modal dialog only while open on small screens', () => {
    const { data, read } = setup()

    expect([read(':role'), read(':aria-modal'), read(':aria-label')]).toEqual([null, null, null])

    data.open()
    expect([read(':role'), read(':aria-modal'), read(':aria-label')]).toEqual(['dialog', 'true', 'Sidebar'])

    data.screenLg = true
    expect([read(':role'), read(':aria-modal')]).toEqual([null, null])
  })

  it('keeps its own role and name', () => {
    const { data, read } = setup('role="region" aria-label="Filters"')

    expect(read(':role')).toBe('region')
    expect(read(':aria-label')).toBeUndefined()

    data.open()
    expect(read(':role')).toBe('dialog')
  })

  it('makes the rest of the page inert while open, but for the backdrop, and restores it', () => {
    const { data } = setup()
    const main = document.getElementById('main')
    document.getElementById('toggle').inert = true

    data.open()
    expect(document.getElementById('top').inert).toBe(true)
    expect(main.inert).toBe(true)
    expect(document.querySelector('[data-tallkit-sidebar-backdrop]').inert).toBe(false)

    data.close()
    expect(document.getElementById('top').inert).toBe(false)
    expect(main.inert).toBe(false)
    expect(document.getElementById('toggle').inert).toBe(true)
  })
})
