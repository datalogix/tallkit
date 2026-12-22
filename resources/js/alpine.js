import { PREFIX, loadScript, syncIgnoredFieldState, guardFormResubmit, guardLoadingButtons } from './utils'
import { installTooltips, tooltipDirective } from './tooltip'

const ALPINE_VERSION = '3'
const ALPINE_URL = (name) => `https://unpkg.com/${name}@${ALPINE_VERSION}/dist/cdn.min.js`
const ALPINE_PLUGINS = [
  '@alpinejs/collapse',
  '@alpinejs/focus',
  '@alpinejs/persist',
  '@alpinejs/resize',
  '@alpinejs/mask',
  '@alpinejs/sort'
]

const loadFromUnpkg = (name) => loadScript(ALPINE_URL(name))

function loadAlpine() {
  return Promise.allSettled(ALPINE_PLUGINS.map(loadFromUnpkg)).then(() => loadFromUnpkg('alpinejs'))
}

const installed = new WeakSet()

// Internal: registers the components as Alpine.data, the tooltip directive, the form guards, the tallkit store and
// the $tallkit/$tk magics on an Alpine instance; once per instance.
export function install(Alpine, tallkit) {
  if (!Alpine || installed.has(Alpine)) {
    return
  }

  installed.add(Alpine)
  window.Alpine ??= Alpine

  registerAlpineComponents(Alpine)

  syncIgnoredFieldState()

  guardFormResubmit()

  guardLoadingButtons()

  installTooltips()
  tooltipDirective(Alpine)

  tallkit.appearance = Alpine.reactive(tallkit.appearance)

  Alpine.store(PREFIX, tallkit)
  Alpine.magic(PREFIX, () => tallkit)
  Alpine.magic('tk', () => tallkit)
}

// Internal: installs on the page's Alpine when it starts, or right away when it already exists; with load and no
// Alpine once the DOM is ready, loads Alpine and its plugins from unpkg. Warns when Alpine started before.
export function bootAlpine(tallkit, { load = true } = {}) {
  let started = false

  document.addEventListener('alpine:init', () => {
    started = true

    if (window.Alpine) {
      install(window.Alpine, tallkit)
      return
    }

    console.warn(
      '[tallkit] Alpine started without `window.Alpine`: register tallkit with `Alpine.plugin(tallkit)` (dist/tallkit.esm.js).'
    )
  })

  if (window.Alpine) {
    warnIfAlreadyStarted()
    install(window.Alpine, tallkit)
    return
  }

  onReady(() => {
    if (window.Alpine || started) {
      return
    }

    if (!load) {
      console.warn('[tallkit] No Alpine found on the page, and loading it is turned off (tallkit.load_alpine).')
      return
    }

    loadAlpine().catch((e) => console.error('[tallkit] Alpine could not be loaded.', e))
  })
}

function registerAlpineComponents(Alpine) {
  const components = Object.fromEntries(
    Object.values(import.meta.glob('./components/*.js', { eager: true })).flatMap((module) =>
      Object.entries(module).filter(([, v]) => typeof v === 'function')
    )
  )

  for (const [name, fn] of Object.entries(components)) {
    Alpine.data(name, fn)
  }
}

function warnIfAlreadyStarted() {
  if (Array.from(document.querySelectorAll('[x-data]')).some((el) => el._x_dataStack)) {
    console.warn(
      '[tallkit] Alpine had already started when tallkit loaded: load tallkit.js before Alpine (or Livewire).'
    )
  }
}

function onReady(callback) {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', callback, { once: true })
  } else {
    callback()
  }
}
