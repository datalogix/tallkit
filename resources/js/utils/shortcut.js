import { dataKey } from './naming'

const SYSTEM_MODIFIERS = ['mod', 'ctrl', 'cmd', 'super', 'meta', 'alt']

// Internal: whether the browser runs on macOS or iOS, where `mod` is ⌘.
export function isApplePlatform(navigator = window.navigator) {
  const platform = navigator?.userAgentData?.platform || navigator?.platform || navigator?.userAgent || ''

  return /mac|iphone|ipad|ipod/i.test(platform)
}

// `mod` is ⌘ (meta) on Apple platforms and Ctrl elsewhere; the rest is Alpine's key modifier syntax, kept as is.
export function resolveShortcut(shortcut, apple = isApplePlatform()) {
  return String(shortcut ?? '')
    .split('.')
    .map((key) => (key === 'mod' ? (apple ? 'meta' : 'ctrl') : key))
    .join('.')
}

// Internal: whether a shortcut uses mod, ctrl, cmd, super, meta or alt (shift alone doesn't count).
export function hasSystemModifier(shortcut) {
  return String(shortcut ?? '')
    .split('.')
    .some((key) => SYSTEM_MODIFIERS.includes(key))
}

// Lets `tk:kbd shortcut` show the keys of the user's platform (the server only guesses it from the user agent).
export function markPlatform(root = document.documentElement) {
  root?.setAttribute(dataKey('platform'), isApplePlatform() ? 'apple' : 'other')
}

// The same rules as TALLKit::isShortcut() and TALLKit::shortcutKeys() in PHP: keep them in step.
export function isShortcut(value) {
  return typeof value === 'string' && /^(?:(?:mod|ctrl|cmd|super|meta|alt|shift)\.)+[a-z0-9-]+$/.test(value)
}

const APPLE_KEYS = { enter: '↩', tab: '⇥', backspace: '⌫', delete: '⌦' }
const OTHER_KEYS = { enter: 'Enter', tab: 'Tab', backspace: 'Backspace', delete: 'Del' }
const KEYS = {
  slash: '/',
  period: '.',
  comma: ',',
  equal: '=',
  minus: '-',
  underscore: '_',
  space: 'Space',
  spacebar: 'Space',
  esc: 'Esc',
  escape: 'Esc',
  up: '↑',
  'arrow-up': '↑',
  down: '↓',
  'arrow-down': '↓',
  left: '←',
  'arrow-left': '←',
  right: '→',
  'arrow-right': '→'
}

// "mod.shift.p" as the user's platform writes it: ⇧⌘P on Apple, Ctrl Shift P elsewhere.
export function shortcutKeys(shortcut, apple = isApplePlatform()) {
  const modifiers = new Set()
  const keys = []

  for (let key of String(shortcut ?? '')
    .toLowerCase()
    .split('.')) {
    key = key === 'mod' ? (apple ? 'meta' : 'ctrl') : key === 'cmd' || key === 'super' ? 'meta' : key

    if (['ctrl', 'alt', 'shift', 'meta'].includes(key)) {
      modifiers.add(key)
    } else if (key !== '') {
      keys.push(
        (apple ? APPLE_KEYS : OTHER_KEYS)[key] ??
          KEYS[key] ??
          (key.length === 1 ? key.toUpperCase() : key.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()))
      )
    }
  }

  const names = apple
    ? { ctrl: '⌃', alt: '⌥', shift: '⇧', meta: '⌘' }
    : { ctrl: 'Ctrl', alt: 'Alt', shift: 'Shift', meta: 'Meta' }
  const parts = [
    ...Object.keys(names)
      .filter((key) => modifiers.has(key))
      .map((key) => names[key]),
    ...keys
  ]

  return parts.join(apple ? '' : ' ')
}
