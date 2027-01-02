// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { followLink, isCurrentHref, linkTarget } from '../../../resources/js/utils/link'
import currentHrefCases from '../../fixtures/current-href.json'

function link(attributes = {}) {
  const a = document.createElement('a')

  Object.entries({ href: '/clients/2', ...attributes }).forEach(([name, value]) => a.setAttribute(name, value))

  return a
}

afterEach(() => {
  vi.restoreAllMocks()
})

describe('followLink', () => {
  it('loads the page', () => {
    const assign = vi.spyOn(window.location, 'assign').mockImplementation(() => {})

    followLink(link())

    expect(assign).toHaveBeenCalledWith(`${window.location.origin}/clients/2`)
  })

  it('opens a new tab for target="_blank" or when asked, and ignores what is no link', () => {
    const open = vi.spyOn(window, 'open').mockImplementation(() => null)
    const assign = vi.spyOn(window.location, 'assign').mockImplementation(() => {})

    followLink(link({ target: '_blank' }))
    followLink(link(), true)
    followLink(document.createElement('a'))
    followLink(null)

    expect(open).toHaveBeenCalledTimes(2)
    expect(open).toHaveBeenCalledWith(`${window.location.origin}/clients/2`, '_blank', 'noopener')
    expect(assign).not.toHaveBeenCalled()
  })
})

describe('linkTarget', () => {
  const press = (init = {}) => new MouseEvent('mousedown', { button: 0, ...init })

  it('opens in place on a plain press of the main button', () => {
    expect(linkTarget(press(), false)).toBe('_self')
    expect(linkTarget(press(), true)).toBe('_self')
  })

  it('opens a new tab with Ctrl, Cmd or Shift', () => {
    expect(linkTarget(press({ ctrlKey: true }), false)).toBe('_blank')
    expect(linkTarget(press({ metaKey: true }), true)).toBe('_blank')
    expect(linkTarget(press({ shiftKey: true }), true)).toBe('_blank')
  })

  it('opens nothing for another button or Ctrl+click on Apple, which shows the context menu', () => {
    expect(linkTarget(press({ button: 1 }), false)).toBeNull()
    expect(linkTarget(press({ button: 2 }), false)).toBeNull()
    expect(linkTarget(press({ ctrlKey: true }), true)).toBeNull()
  })
})

describe('isCurrentHref', () => {
  const at = 'https://app.test/users/5?tab=a&tags[]=x&tags[]=y&dup=1&dup=2'

  it('matches the path or a page under it, as TALLKit::isCurrentHref()', () => {
    expect(isCurrentHref('/users', false, true, at)).toBe(true)
    expect(isCurrentHref('/users/', false, true, at)).toBe(true)
    expect(isCurrentHref('/users', true, true, at)).toBe(false)
    expect(isCurrentHref('/users/5', true, true, at)).toBe(true)
    expect(isCurrentHref('/use', false, true, at)).toBe(false)
    expect(isCurrentHref('/', false, true, at)).toBe(false)
    expect(isCurrentHref('/', false, true, 'https://app.test/')).toBe(true)
    expect(isCurrentHref('/caf%C3%A9', false, true, 'https://app.test/café/1')).toBe(true)
  })

  it('needs the same host and never matches a fragment', () => {
    expect(isCurrentHref('https://APP.test/users', false, true, at)).toBe(true)
    expect(isCurrentHref('https://other.test/users', false, true, at)).toBe(false)
    expect(isCurrentHref('#top', false, true, at)).toBe(false)
    expect(isCurrentHref('', false, true, at)).toBe(false)
    expect(isCurrentHref('http://[bad', false, true, at)).toBe(false)
  })

  it('needs every key of the href query with the same value, unless query is false', () => {
    expect(isCurrentHref('/users?tab=a', false, true, at)).toBe(true)
    expect(isCurrentHref('/users?tab=b', false, true, at)).toBe(false)
    expect(isCurrentHref('/users?tab=b', false, false, at)).toBe(true)
    expect(isCurrentHref('/users?tags[]=x&tags[]=y', false, true, at)).toBe(true)
    expect(isCurrentHref('/users?tags[]=x', false, true, at)).toBe(false)
    expect(isCurrentHref('/users?dup=2', false, true, at)).toBe(true)
  })
})

describe('isCurrentHref on the fixture shared with TALLKit::isCurrentHref()', () => {
  it.each(currentHrefCases)('$href at $current (exact $exact, query $query) is $expected', (c) => {
    expect(isCurrentHref(c.href, c.exact, c.query, c.current)).toBe(c.expected)
  })
})
