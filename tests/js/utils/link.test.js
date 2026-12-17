// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { followLink, linkTarget } from '../../../resources/js/utils/link'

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
