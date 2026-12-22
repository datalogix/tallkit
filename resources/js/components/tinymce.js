import {
  loadRemoteAssets,
  loadScript,
  uploadEditorFile,
  reportUploadFailed,
  emit,
  isDarkMode,
  onColorSchemeChange,
  mergeOptions
} from '../utils'
import { dataOptions } from '../mixins/data-options'
import { EDITOR_GROUP_ORDER, editorField, parseToolbar } from '../mixins/editor'
import { loadable } from './loadable'

const GROUPS = {
  text: {
    toolbar: 'bold italic underline strikethrough | removeformat'
  },
  heading: {
    toolbar: 'blocks'
  },
  color: {
    toolbar: 'forecolor backcolor'
  },
  size: {
    toolbar: 'fontsize'
  },
  script: {
    toolbar: 'subscript superscript'
  },
  align: {
    toolbar: 'alignleft aligncenter alignright alignjustify'
  },
  link: {
    plugins: 'link autolink',
    toolbar: 'link'
  },
  list: {
    plugins: 'lists',
    toolbar: 'numlist bullist'
  },
  media: {
    plugins: 'image media',
    toolbar: 'image media'
  },
  table: {
    plugins: 'table',
    toolbar: 'table'
  },
  quote: {
    toolbar: 'blockquote'
  },
  code: {
    plugins: 'code codesample',
    toolbar: 'code codesample'
  }
}

function resolveConfig(toolbar) {
  const groups = parseToolbar(toolbar, EDITOR_GROUP_ORDER) ?? EDITOR_GROUP_ORDER

  if (!groups.length) {
    return { plugins: '', toolbar: false }
  }

  return {
    plugins: groups
      .map((group) => GROUPS[group]?.plugins)
      .filter(Boolean)
      .join(' '),
    toolbar: ['undo redo', ...groups.map((group) => GROUPS[group]?.toolbar).filter(Boolean)].join(' | ')
  }
}

const LANGUAGES = 'https://cdn.jsdelivr.net/npm/tinymce-i18n@26/langs8'
const CDN = 'https://cdn.jsdelivr.net/npm/tinymce@8'

async function loadLanguage(locale) {
  if (!locale) return null

  const [language, region] = String(locale).replaceAll('_', '-').split('-')

  if (language.toLowerCase() === 'en') return null

  const candidates = [
    ...new Set(
      [
        region ? `${language.toLowerCase()}-${region.toUpperCase()}` : null,
        language.toLowerCase(),
        `${language.toLowerCase()}-${language.toUpperCase()}`
      ].filter(Boolean)
    )
  ]

  for (const name of candidates) {
    try {
      await loadScript(`${LANGUAGES}/${name}.js`)

      return name
    } catch {}
  }

  return null
}

// tk:tinymce: loads TinyMCE 8 and its `locale` translation from the CDN (plus `scripts`/`styles`) with the `toolbar`
// groups, and keeps the field's input as its HTML; images go to `upload`, failures in `messages`.
export function tinymce({
  options = {},
  scripts = [],
  styles = [],
  toolbar = null,
  upload = null,
  messages = {},
  title = null,
  locale = null
} = {}) {
  const _loadable = loadable()

  let editor = null

  return {
    ..._loadable,
    ...dataOptions(),
    ...editorField(),

    _stopColorScheme: null,

    getEditor() {
      return editor
    },

    init() {
      this.initField()

      this.load(() =>
        loadRemoteAssets(() => typeof window.tinymce?.init === 'function', `${CDN}/tinymce.min.js`, null, {
          scripts,
          styles
        }).then(() => this.mount())
      )

      this._stopColorScheme = onColorSchemeChange(() => this.remount())
    },

    remount() {
      if (!editor || this.isDestroyed()) return

      editor.remove()
      editor = null
      this.mount().catch((e) => this.fail(e))
    },

    applyExternalValue(value) {
      editor?.setContent(value ?? '')
    },

    async mount() {
      if (this.isDestroyed()) return

      const { plugins, toolbar: buttons } = resolveConfig(toolbar)
      const dark = isDarkMode()
      const extra = mergeOptions(options, this.getDataOptions(this.input))

      const language = await loadLanguage(locale)

      const [created] = await window.tinymce.init({
        ...(language ? { language } : {}),
        target: this.input,
        license_key: 'gpl',
        // An element with id="tinymce" is window.tinymce when the script runs, and TinyMCE reads its base URL from it.
        ...(document.querySelector(`script[src="${CDN}/tinymce.min.js"]`) ? { base_url: CDN, suffix: '.min' } : {}),
        menubar: false,
        plugins,
        toolbar: buttons,
        promotion: false,
        branding: false,
        skin: dark ? 'oxide-dark' : 'oxide',
        content_css: dark ? 'dark' : 'default',
        // The dark content CSS paints the text area navy: let the field's own background show through instead
        // (color-scheme dark, or the browser fills a transparent iframe with white).
        ...(dark ? { content_style: ':root { color-scheme: dark; } html, body { background: transparent; }' } : {}),
        ...(upload?.url ? { images_upload_handler: (blobInfo) => this.uploadImage(blobInfo) } : {}),
        convert_urls: false,
        ...(title ? { iframe_aria_text: title } : {}),
        ...extra,
        setup: (instance) => {
          instance.on('change input undo redo', () => {
            this.sync(instance.getContent())
          })

          extra.setup?.(instance)
        }
      })

      if (this.isDestroyed()) {
        created?.remove()
        return
      }

      editor = created
      editor.iframeElement?.setAttribute(
        'title',
        title || editor.options?.get?.('iframe_aria_text') || 'Rich Text Area'
      )

      this.followLockState((locked) => editor?.mode.set(locked ? 'readonly' : 'design'))
      this.followFieldAria(() => editor?.iframeElement)

      emit(this.input, 'rendered', { editor }, { later: true })

      if (dark !== isDarkMode()) this.remount()
    },

    async uploadImage(blobInfo) {
      const blob = blobInfo.blob()
      const file = new File([blob], blobInfo.filename(), { type: blob.type })

      try {
        return await uploadEditorFile(file, 'image', upload, messages)
      } catch (e) {
        throw { message: reportUploadFailed(this.input ?? this.$root, e, file, 'image', messages, false), remove: true }
      }
    },

    destroy() {
      _loadable.destroy.call(this)
      this.stopFollowingField()
      this._stopColorScheme?.()
      editor?.remove()
      editor = null
    }
  }
}
