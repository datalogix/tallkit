import { storageKey, getStoredText, setStoredText, prefersReducedMotion, isDarkMode } from './utils'

const STORAGE_KEY = storageKey('appearance')
const MODES = ['system', 'light', 'dark']

const toMode = (value) => (MODES.includes(value) ? value : null)
const storedMode = () => toMode(getStoredText(STORAGE_KEY))
const systemDark = () => window.matchMedia('(prefers-color-scheme: dark)')

// tallkit.appearance: the light/dark mode, stored as the user's choice and kept in step across tabs, Livewire
// navigation and the system setting. Read and change it through window.tallkit.appearance, the reactive copy.
export const appearance = {
  // The appearance used while nothing is stored (config tallkit.appearance); never stored itself.
  initial: 'system',
  mode: storedMode() ?? 'system',

  // Called once by the layout with the configured appearance: shows the stored mode, or that one.
  init(initial) {
    this.initial = toMode(initial) ?? 'system'
    this.show(storedMode() ?? this.initial)

    document.addEventListener('livewire:navigated', () =>
      window.tallkit.appearance.show(window.tallkit.appearance.mode)
    )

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
  },

  // Whether dark mode is on screen now (System resolved).
  isDark() {
    return isDarkMode()
  },

  isLight() {
    return !this.isDark()
  },

  // Puts a mode on screen without storing it.
  show(mode) {
    document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && systemDark().matches))
    this.mode = mode
  },

  // Shows dark mode and, unless persist is false, stores it.
  applyDark(persist = true) {
    this.show('dark')
    if (persist) setStoredText(STORAGE_KEY, 'dark')
  },

  // Shows light mode and, unless persist is false, stores it.
  applyLight(persist = true) {
    this.show('light')
    if (persist) setStoredText(STORAGE_KEY, 'light')
  },

  // The user's choice: shown and stored, System included, so it outlasts the initial appearance.
  apply(mode) {
    if (!toMode(mode)) return

    this.show(mode)
    setStoredText(STORAGE_KEY, mode)
  },

  // Switches between light and dark and stores it. With the click event, a circle grows from the pointer (or the
  // button's center from the keyboard) through a view transition; options are the animation's (duration...).
  toggle(event, options = {}) {
    const canAnimate = typeof document.startViewTransition === 'function' && !prefersReducedMotion()

    if (!canAnimate || !event) {
      return this.isDark() ? this.applyLight() : this.applyDark()
    }

    document.documentElement.classList.add('tallkit-appearance-transition')

    const transition = document.startViewTransition(() => (this.isDark() ? this.applyLight() : this.applyDark()))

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
