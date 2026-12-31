import { onLivewireNavigated, storageKey, storedText, setStoredText, prefersReducedMotion, isDarkMode } from './utils'

const STORAGE_KEY = storageKey('appearance')
const MODES = ['system', 'light', 'dark']

const toMode = (value) => (MODES.includes(value) ? value : null)
const storedMode = () => toMode(storedText(STORAGE_KEY))
const systemDark = () => window.matchMedia('(prefers-color-scheme: dark)')

let listening = false

function listen() {
  if (listening) return

  listening = true

  onLivewireNavigated(() => window.tallkit.appearance.show(window.tallkit.appearance.mode))

  window.addEventListener('storage', (event) => {
    if (event.key === STORAGE_KEY || event.key === null) {
      window.tallkit.appearance.show(toMode(event.newValue) ?? window.tallkit.appearance.initial)
    }
  })

  systemDark().addEventListener('change', () => {
    if (window.tallkit.appearance.mode === 'system') {
      window.tallkit.appearance.show('system')
    }
  })
}

export const appearance = {
  initial: 'system',
  mode: storedMode() ?? 'system',
  dark: false,

  init(initial) {
    this.initial = toMode(initial) ?? 'system'
    this.show(storedMode() ?? this.initial)
    listen()
  },

  isDark() {
    return isDarkMode()
  },

  isLight() {
    return !this.isDark()
  },

  show(mode) {
    this.dark = mode === 'dark' || (mode === 'system' && systemDark().matches)
    document.documentElement.classList.toggle('dark', this.dark)
    this.mode = mode
  },

  apply(mode, { persist = true } = {}) {
    if (!toMode(mode)) return

    this.show(mode)
    if (persist) setStoredText(STORAGE_KEY, mode)
  },

  toggle(event, options = {}) {
    const canAnimate = typeof document.startViewTransition === 'function' && !prefersReducedMotion()

    if (!canAnimate || !event) {
      return this.apply(this.isDark() ? 'light' : 'dark')
    }

    document.documentElement.classList.add('tallkit-appearance-transition')

    const transition = document.startViewTransition(() => this.apply(this.isDark() ? 'light' : 'dark'))

    transition.finished.finally(() => document.documentElement.classList.remove('tallkit-appearance-transition'))
    const rect = event.currentTarget?.getBoundingClientRect?.()
    const fromKeyboard = !event.clientX && !event.clientY && rect
    const x = fromKeyboard ? rect.left + rect.width / 2 : event.clientX || 0
    const y = fromKeyboard ? rect.top + rect.height / 2 : event.clientY || 0
    const endRadius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y))

    transition.ready
      .then(() => {
        const clipPath = [`circle(0px at ${x}px ${y}px)`, `circle(${endRadius}px at ${x}px ${y}px)`]
        document.documentElement.animate(
          {
            clipPath: this.isDark() ? [...clipPath].reverse() : clipPath
          },
          {
            duration: 300,
            easing: 'ease-in',
            ...(options || {}),
            pseudoElement: this.isDark() ? '::view-transition-old(root)' : '::view-transition-new(root)'
          }
        )
      })
      .catch(() => {})
  }
}
