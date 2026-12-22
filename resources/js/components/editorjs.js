import { loadRemoteAssets, emit, mergeOptions, sanitizeEditorjsData } from '../utils'
import { dataOptions } from '../mixins/data-options'
import { EDITOR_GROUP_ORDER, editorField, parseToolbar } from '../mixins/editor'
import { loadable } from './loadable'

const GROUPS = {
  text: {
    scripts: [
      'https://cdn.jsdelivr.net/npm/@editorjs/inline-code@1',
      'https://cdn.jsdelivr.net/npm/@editorjs/underline@1'
    ],
    inline: ['bold', 'italic', 'underline', 'inlineCode'],
    tools: () => ({
      inlineCode: window.InlineCode,
      underline: window.Underline
    })
  },
  heading: {
    scripts: ['https://cdn.jsdelivr.net/npm/@editorjs/header@2'],
    tools: () => ({
      heading: window.Header
    })
  },
  color: {
    scripts: ['https://cdn.jsdelivr.net/npm/@editorjs/marker@1'],
    inline: ['marker'],
    tools: () => ({
      marker: window.Marker
    })
  },
  link: {
    scripts: [],
    inline: ['link'],
    tools: () => ({})
  },
  list: {
    scripts: ['https://cdn.jsdelivr.net/npm/@editorjs/list@2'],
    tools: () => ({
      list: { class: window.EditorjsList, inlineToolbar: true }
    })
  },
  media: {
    scripts: [
      'https://cdn.jsdelivr.net/npm/@editorjs/simple-image@1',
      'https://cdn.jsdelivr.net/npm/@editorjs/embed@2'
    ],
    tools: () => ({
      simpleImage: window.SimpleImage,
      embed: window.Embed
    })
  },
  table: {
    scripts: ['https://cdn.jsdelivr.net/npm/@editorjs/table@2'],
    tools: () => ({
      table: window.Table
    })
  },
  quote: {
    scripts: [
      'https://cdn.jsdelivr.net/npm/@editorjs/quote@2',
      'https://cdn.jsdelivr.net/npm/@editorjs/warning@1',
      'https://cdn.jsdelivr.net/npm/@editorjs/delimiter@1'
    ],
    tools: () => ({
      quote: { class: window.Quote, inlineToolbar: true },
      warning: window.Warning,
      delimiter: window.Delimiter
    })
  },
  code: {
    scripts: ['https://cdn.jsdelivr.net/npm/@editorjs/code@2', 'https://cdn.jsdelivr.net/npm/@editorjs/raw@2'],
    tools: () => ({
      code: window.CodeTool,
      raw: window.RawTool
    })
  }
}

function parseData(value) {
  if (!value) return undefined

  try {
    const data = typeof value === 'string' ? JSON.parse(value) : value

    if (data && Array.isArray(data.blocks))
      return sanitizeEditorjsData(data, (html) => window.DOMPurify.sanitize(html), window.Embed?.services)
  } catch {}

  console.warn('[tallkit] The Editor.js value is not Editor.js data (JSON with "blocks"): it starts empty.', value)

  return undefined
}

// tk:editorjs: loads Editor.js and the tools of the `toolbar` groups from the CDN (plus `scripts`/`styles`), and keeps
// the field's input as the sanitized JSON; `i18n` overrides the texts.
export function editorjs({ options = {}, scripts = [], styles = [], toolbar = null, i18n = null } = {}) {
  const _loadable = loadable()

  let editor = null

  return {
    ..._loadable,
    ...dataOptions(),
    ...editorField(),

    _saveToken: 0,

    getEditor() {
      return editor
    },

    init() {
      this.initField()

      const groups = parseToolbar(toolbar, EDITOR_GROUP_ORDER) ?? EDITOR_GROUP_ORDER

      this.load(() =>
        loadRemoteAssets(
          () => !!window.EditorJS && !!window.DOMPurify,
          [
            'https://cdn.jsdelivr.net/npm/dompurify@3/dist/purify.min.js',
            'https://cdn.jsdelivr.net/npm/@editorjs/editorjs@2',
            ...groups.flatMap((group) => GROUPS[group]?.scripts ?? [])
          ],
          null,
          { scripts, styles }
        ).then(() => this.mount(groups))
      )
    },

    applyExternalValue(value) {
      editor.render(parseData(value) ?? { blocks: [] })
    },

    mount(groups) {
      if (this.isDestroyed()) return

      const extra = mergeOptions(options, this.getDataOptions(this.input))

      editor = new window.EditorJS({
        ...mergeOptions(
          {
            holder: this.$refs.root,
            tools: groups.reduce((tools, group) => ({ ...tools, ...GROUPS[group]?.tools() }), {}),
            inlineToolbar: groups.flatMap((group) => GROUPS[group]?.inline ?? []),
            ...(i18n ? { i18n: { messages: i18n } } : {}),
            data: parseData(this.input.value),
            readOnly: this.lockState() !== null
          },
          extra
        ),
        onChange: async (api, event) => {
          extra.onChange?.(api, event)

          const token = ++this._saveToken
          const output = await api.saver.save()

          if (token !== this._saveToken) return

          this.sync(output.blocks?.length ? JSON.stringify(output) : '')
        }
      })

      const instance = editor

      return editor.isReady.then(() => {
        if (this.isDestroyed()) {
          instance.destroy?.()
          return
        }

        this.followLockState((locked) => {
          if (instance?.readOnly && instance.readOnly.isEnabled !== locked) instance.readOnly.toggle(locked)
        })
        this.followFieldAria(() => this.$refs.root)

        emit(this.input, 'rendered', { editor }, { later: true })
      })
    },

    async destroy() {
      _loadable.destroy.call(this)
      this.stopFollowingField()
      const instance = editor
      editor = null
      await instance?.destroy()
    }
  }
}
