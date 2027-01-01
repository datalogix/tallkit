import { loadRemoteAssets, escapeHtml, watchScrollRegion } from '../utils'
import { loadable } from './loadable'

const CDN = 'https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11/build'

export function highlightjs({ language = null, label = '' } = {}) {
  const _loadable = loadable()

  return {
    ..._loadable,

    _stopScrollRegion: null,

    // The code the server rendered as text, shown as is until the library loads, and if it never does.
    _source: '',

    init() {
      this._source = this.$root.querySelector('code')?.textContent ?? ''
      this._stopScrollRegion = watchScrollRegion(this.$root.querySelector('pre'), label)

      this.load(() => loadRemoteAssets(() => !!window.hljs, `${CDN}/highlight.min.js`))
    },

    destroy() {
      _loadable.destroy.call(this)
      this._stopScrollRegion?.()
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
