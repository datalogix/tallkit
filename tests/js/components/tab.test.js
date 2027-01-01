// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from 'vitest'
import { tab } from '../../../resources/js/components/tab'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => fakeAlpine())

describe('tab', () => {
  it('points aria-controls only at a panel that exists', () => {
    const root = html(`<div><div role="tabpanel" id="a-panel"></div></div>`)
    const data = mount(tab(), root)

    expect(data.panelOf('a-panel')).toBe('a-panel')
    expect(data.panelOf('b-panel')).toBeNull()
  })
})
