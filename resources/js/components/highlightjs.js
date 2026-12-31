import {
  dataKey,
  dataSelector,
  loadRemoteAssets,
  escapeHtml,
  isDarkMode,
  onColorSchemeChange,
  pageNonce
} from '../utils'
import { loadable } from './loadable'

const CDN = 'https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11/build'

const THEMES = {
  light: `${CDN}/styles/github.min.css`,
  dark: `${CDN}/styles/github-dark.min.css`
}

let followingTheme = false

function syncTheme() {
  const href = isDarkMode() ? THEMES.dark : THEMES.light
  let link = document.querySelector(`link${dataSelector('highlightjs-theme')}`)

  if (!link) {
    link = document.createElement('link')
    link.rel = 'stylesheet'
    link.setAttribute(dataKey('highlightjs-theme'), '')
    if (pageNonce()) link.nonce = pageNonce()
    document.head.appendChild(link)
  }

  if (link.getAttribute('href') !== href) link.setAttribute('href', href)
}

function followTheme() {
  syncTheme()

  if (followingTheme) return

  followingTheme = true
  onColorSchemeChange(syncTheme)
}

export function highlightjs({ language = null } = {}) {
  return {
    ...loadable(),

    // The code the server rendered as text, shown as is until the library loads, and if it never does.
    _source: '',

    init() {
      this._source = this.$root.querySelector('code')?.textContent ?? ''

      this.load(() => loadRemoteAssets(() => !!window.hljs, `${CDN}/highlight.min.js`).then(() => followTheme()))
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
