import { bind } from './bind'
import { dataKey } from './naming'

const SYSTEM_MODIFIERS = ['mod', 'ctrl', 'cmd', 'super', 'meta', 'alt']

export function isApplePlatform(navigator = window.navigator) {
  const platform = navigator?.userAgentData?.platform || navigator?.platform || navigator?.userAgent || ''

  return /mac|iphone|ipad|ipod/i.test(platform)
}

export function resolveShortcut(shortcut, apple = isApplePlatform()) {
  return String(shortcut ?? '')
    .split('.')
    .map((key) => (key === 'mod' ? (apple ? 'meta' : 'ctrl') : key))
    .join('.')
}

export function hasSystemModifier(shortcut) {
  return String(shortcut ?? '')
    .split('.')
    .some((key) => SYSTEM_MODIFIERS.includes(key))
}

export function markPlatform(root = document.documentElement) {
  root?.setAttribute(dataKey('platform'), isApplePlatform() ? 'apple' : 'other')
}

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

export function bindShortcut(el, shortcut, callback) {
  const typable = !hasSystemModifier(shortcut)

  bind(el, {
    [`@keydown.${resolveShortcut(shortcut)}.document`](event) {
      if (typable && isTypingIn(event.target)) return

      if (callback(event) === false) return

      event.preventDefault()
    }
  })
}

const NON_TEXT_INPUTS = ['checkbox', 'radio', 'button', 'submit', 'reset', 'range', 'color', 'file', 'image']

export function isTypingIn(target) {
  if (!(target instanceof Element)) return false

  if (target.isContentEditable || target.closest('[contenteditable]:not([contenteditable="false"])')) return true
  if (target.matches('textarea, select')) return true

  return target.matches('input') && !NON_TEXT_INPUTS.includes(target.type)
}
