// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import {
  formatShortcut,
  hasSystemModifier,
  isApplePlatform,
  isShortcut,
  markPlatform,
  resolveShortcut
} from '../../../resources/js/utils/shortcut'
import { bindShortcut } from '../../../resources/js/utils/bind'
import { fakeAlpine, html } from '../alpine'

const mac = { userAgentData: { platform: 'macOS' } }
const windows = { userAgentData: { platform: 'Windows' } }

afterEach(() => {
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
  delete window.Alpine
})

describe('isApplePlatform', () => {
  it('reads the platform from userAgentData, navigator.platform or the user agent', () => {
    expect(isApplePlatform(mac)).toBe(true)
    expect(isApplePlatform(windows)).toBe(false)
    expect(isApplePlatform({ platform: 'MacIntel' })).toBe(true)
    expect(isApplePlatform({ platform: 'iPhone' })).toBe(true)
    expect(isApplePlatform({ platform: 'Linux x86_64' })).toBe(false)
    expect(isApplePlatform({ userAgent: 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)' })).toBe(true)
    expect(isApplePlatform({})).toBe(false)
    expect(isApplePlatform(undefined)).toBe(false)
  })
})

describe('resolveShortcut', () => {
  it('turns mod into meta on Apple platforms and ctrl elsewhere', () => {
    expect(resolveShortcut('mod.k', true)).toBe('meta.k')
    expect(resolveShortcut('mod.k', false)).toBe('ctrl.k')
    expect(resolveShortcut('mod.shift.p', true)).toBe('meta.shift.p')
  })

  it('keeps other shortcuts as they are', () => {
    expect(resolveShortcut('ctrl.k', true)).toBe('ctrl.k')
    expect(resolveShortcut('meta.k', false)).toBe('meta.k')
    expect(resolveShortcut('slash', true)).toBe('slash')
    expect(resolveShortcut('model', true)).toBe('model')
  })

  it('reads the platform when none is given', () => {
    vi.stubGlobal('navigator', mac)
    expect(resolveShortcut('mod.k')).toBe('meta.k')

    vi.stubGlobal('navigator', windows)
    expect(resolveShortcut('mod.k')).toBe('ctrl.k')
  })
})

describe('hasSystemModifier', () => {
  it('is true for shortcuts with ctrl, cmd, meta, super, alt or mod', () => {
    expect(hasSystemModifier('mod.k')).toBe(true)
    expect(hasSystemModifier('ctrl.k')).toBe(true)
    expect(hasSystemModifier('alt.n')).toBe(true)
    expect(hasSystemModifier('slash')).toBe(false)
    expect(hasSystemModifier('shift.slash')).toBe(false)
    expect(hasSystemModifier(null)).toBe(false)
  })
})

describe('isShortcut', () => {
  it('needs at least one modifier and a key', () => {
    expect(isShortcut('mod.k')).toBe(true)
    expect(isShortcut('ctrl.shift.p')).toBe(true)
    expect(isShortcut('k')).toBe(false)
    expect(isShortcut('Ctrl K')).toBe(false)
    expect(isShortcut('/')).toBe(false)
    expect(isShortcut(null)).toBe(false)
  })
})

describe('formatShortcut', () => {
  it('writes the keys as each platform does, like the PHP side', () => {
    expect(formatShortcut('mod.k', true)).toBe('⌘K')
    expect(formatShortcut('mod.k', false)).toBe('Ctrl K')
    expect(formatShortcut('mod.shift.p', true)).toBe('⇧⌘P')
    expect(formatShortcut('shift.mod.p', false)).toBe('Ctrl Shift P')
    expect(formatShortcut('mod.enter', true)).toBe('⌘↩')
    expect(formatShortcut('mod.enter', false)).toBe('Ctrl Enter')
    expect(formatShortcut('alt.arrow-up', false)).toBe('Alt ↑')
    expect(formatShortcut('ctrl.slash', false)).toBe('Ctrl /')
    expect(formatShortcut('mod.page-down', false)).toBe('Ctrl Page Down')
  })
})

describe('markPlatform', () => {
  it('marks the root with the platform', () => {
    vi.stubGlobal('navigator', mac)
    markPlatform()
    expect(document.documentElement.getAttribute('data-tallkit-platform')).toBe('apple')

    vi.stubGlobal('navigator', windows)
    markPlatform()
    expect(document.documentElement.getAttribute('data-tallkit-platform')).toBe('other')
  })
})

describe('bindShortcut', () => {
  let alpine

  beforeEach(() => {
    alpine = fakeAlpine()
  })

  it('binds mod to the platform modifier', () => {
    const el = html('<div></div>')

    vi.stubGlobal('navigator', mac)
    bindShortcut(el, 'mod.k', () => {})
    expect(alpine.binding(el, '@keydown.meta.k.document')).toBeTypeOf('function')

    vi.stubGlobal('navigator', windows)
    bindShortcut(el, 'mod.k', () => {})
    expect(alpine.binding(el, '@keydown.ctrl.k.document')).toBeTypeOf('function')
  })

  it('ignores a shortcut without system modifier while the user types, but not one with mod', () => {
    document.body.innerHTML = '<div id="a"></div><div id="b"></div><input>'
    const typed = vi.fn()
    const modded = vi.fn()

    vi.stubGlobal('navigator', windows)
    bindShortcut(document.getElementById('a'), 'slash', typed)
    bindShortcut(document.getElementById('b'), 'mod.k', modded)

    const input = document.querySelector('input')
    const event = { target: input, preventDefault: vi.fn() }

    alpine.binding(document.getElementById('a'), '@keydown.slash.document')(event)
    alpine.binding(document.getElementById('b'), '@keydown.ctrl.k.document')(event)

    expect(typed).not.toHaveBeenCalled()
    expect(modded).toHaveBeenCalledOnce()
    expect(event.preventDefault).toHaveBeenCalledOnce()
  })
})
