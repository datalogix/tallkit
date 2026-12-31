import { loadRemoteAssets, escapeHtml } from '../utils'
import { loadable } from './loadable'

const CDN = 'https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11/build'

export function highlightjs({ language = null } = {}) {
  return {
    ...loadable(),

    // The code the server rendered as text, shown as is until the library loads, and if it never does.
    _source: '',

    init() {
      this._source = this.$root.querySelector('code')?.textContent ?? ''

      this.load(() => loadRemoteAssets(() => !!window.hljs, `${CDN}/highlight.min.js`))
    },

    render(code = this._source, lang = language) {
      if (!this.isCompleted() || !window.hljs) return escapeHtml(code)

      try {
        return (lang ? window.hljs.highlight(code, { language: lang }) : window.hljs.highlightAuto(code)).value
      } catch (e) {
        return escapeHtml(code)
      }
    }
  }
}
