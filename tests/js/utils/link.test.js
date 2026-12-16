// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { followLink, isNavigateLink } from '../../../resources/js/utils/link'

function link(attributes = {}) {
  const a = document.createElement('a')

  Object.entries({ href: '/clients/2', ...attributes }).forEach(([name, value]) => a.setAttribute(name, value))

  return a
}

afterEach(() => {
  vi.restoreAllMocks()
  delete window.Livewire
})

describe('isNavigateLink', () => {
  it('reads wire:navigate with or without modifiers', () => {
    expect(isNavigateLink(link({ 'wire:navigate': '' }))).toBe(true)
    expect(isNavigateLink(link({ 'wire:navigate.hover': '' }))).toBe(true)
    expect(isNavigateLink(link())).toBe(false)
    expect(isNavigateLink(null)).toBe(false)
  })
})

describe('followLink', () => {
  it('navigates with Livewire for a wire:navigate link of this site', () => {
    window.Livewire = { navigate: vi.fn() }
    const assign = vi.spyOn(window.location, 'assign').mockImplementation(() => {})

    followLink(link({ 'wire:navigate': '' }))

    expect(window.Livewire.navigate).toHaveBeenCalledWith(`${window.location.origin}/clients/2`)
    expect(assign).not.toHaveBeenCalled()
  })

  it('loads the page without wire:navigate, without Livewire or for another site', () => {
    const assign = vi.spyOn(window.location, 'assign').mockImplementation(() => {})

    followLink(link())
    followLink(link({ 'wire:navigate': '' }))

    window.Livewire = { navigate: vi.fn() }
    followLink(link({ 'wire:navigate': '', href: 'https://example.com/a' }))

    expect(assign).toHaveBeenCalledTimes(3)
    expect(assign).toHaveBeenLastCalledWith('https://example.com/a')
    expect(window.Livewire.navigate).not.toHaveBeenCalled()
  })

  it('opens a new tab for target="_blank" and ignores what is no link', () => {
    const open = vi.spyOn(window, 'open').mockImplementation(() => null)

    followLink(link({ target: '_blank' }))
    followLink(document.createElement('a'))
    followLink(null)

    expect(open).toHaveBeenCalledOnce()
    expect(open).toHaveBeenCalledWith(`${window.location.origin}/clients/2`, '_blank', 'noopener')
  })
})
