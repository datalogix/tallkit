import { loadRemoteAssets, escapeHtml, isDarkAt, onColorSchemeChange } from '../utils'
import { loadable } from './loadable'

export function prettyPrintJson({ options = null } = {}) {
  const _loadable = loadable()

  return {
    ..._loadable,

    _source: '',
    _stopColorScheme: null,

    init() {
      this._source = this.$root.querySelector('pre')?.textContent ?? ''

      const syncScheme = () => this.$root.classList.toggle('dark-mode', isDarkAt(this.$root))
      syncScheme()
      this._stopColorScheme = onColorSchemeChange(syncScheme)

      this.load(() =>
        loadRemoteAssets(
          () => !!window.prettyPrintJson,
          'https://cdn.jsdelivr.net/npm/pretty-print-json@3/dist/pretty-print-json.min.js',
          'https://cdn.jsdelivr.net/npm/pretty-print-json@3/dist/css/pretty-print-json.min.css'
        )
      )
    },

    destroy() {
      _loadable.destroy.call(this)
      this._stopColorScheme?.()
    },

    render(data = this._source, renderOptions = options) {
      const text = () => escapeHtml(typeof data === 'string' ? data : JSON.stringify(data, null, 2))

      if (!this.isCompleted() || !window.prettyPrintJson) return text()

      try {
        return window.prettyPrintJson.toHtml(typeof data === 'string' ? JSON.parse(data) : data, renderOptions || {})
      } catch (e) {
        return text()
      }
    }
  }
}
