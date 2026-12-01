import { storageKey, getStoredText, setStoredText, removeStored, prefersReducedMotion, isDarkMode } from './utils'

const STORAGE_KEY = storageKey('appearance')
const MODES = ['system', 'light', 'dark']

const toMode = (value) => (MODES.includes(value) ? value : 'system')
const systemDark = () => window.matchMedia('(prefers-color-scheme: dark)')

export const appearance = {
  mode: toMode(getStoredText(STORAGE_KEY)),

  init() {
    this.apply(this.mode)

    document.addEventListener('livewire:navigated', () =>
      window.tallkit.appearance.apply(window.tallkit.appearance.mode)
    )

    window.addEventListener('storage', (event) => {
      if (event.key === STORAGE_KEY || event.key === null) window.tallkit.appearance.apply(toMode(event.newValue))
    })

    systemDark().addEventListener('change', () => {
      if (window.tallkit.appearance.mode === 'system') {
        window.tallkit.appearance.apply('system')
      }
    })
  },

  isDark() {
    return isDarkMode()
  },

  isLight() {
    return !this.isDark()
  },

  applyDark(persist = true) {
    document.documentElement.classList.add('dark')
    if (persist) setStoredText(STORAGE_KEY, 'dark')
    this.mode = 'dark'
  },

  applyLight(persist = true) {
    document.documentElement.classList.remove('dark')
    if (persist) setStoredText(STORAGE_KEY, 'light')
    this.mode = 'light'
  },

  apply(mode) {
    if (mode === 'system') {
      removeStored(STORAGE_KEY)
      if (systemDark().matches) {
        this.applyDark(false)
      } else {
        this.applyLight(false)
      }
      this.mode = 'system'
    } else if (mode === 'dark') {
      this.applyDark()
    } else if (mode === 'light') {
      this.applyLight()
    }
  },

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
