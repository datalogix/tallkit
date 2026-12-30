import {
  blurOnFocusLeave,
  csrfHeaders,
  dataKey,
  emit,
  focusOnLabelClick,
  format,
  formatUploadSize,
  hasBlurModel,
  onFormReset,
  queryData,
  setFieldValue,
  wireModel
} from '../utils'
import { toast, TOAST_CONTAINER_KEY } from '../toast'

export const EDITOR_GROUP_ORDER = [
  'text',
  'heading',
  'color',
  'size',
  'script',
  'align',
  'link',
  'list',
  'media',
  'table',
  'quote',
  'code'
]

export function parseToolbar(toolbar, groupOrder) {
  const tokens = (toolbar ?? '').trim().split(/\s+/).filter(Boolean)

  if (!tokens.length) {
    return null
  }

  if (tokens.includes('none')) {
    return []
  }

  tokens
    .filter((token) => token !== 'full' && !groupOrder.includes(token))
    .forEach((token) => console.warn(`[tallkit] Unknown editor toolbar group "${token}"`))

  if (tokens.includes('full')) {
    return groupOrder
  }

  return groupOrder.filter((group) => tokens.includes(group))
}

export function editorField() {
  return {
    _stopBlur: null,
    _modelEffect: null,
    _lockObserver: null,
    _ariaObserver: null,
    _stopLabelFocus: null,
    input: null,
    _lastSynced: null,

    initField() {
      this.input = queryData(this.$root, 'control')

      this._stopBlur?.()
      this._stopBlur = hasBlurModel(this.input) ? blurOnFocusLeave(this.$root, this.input) : null

      // The label points at the hidden field: a click on it focuses the editor instead.
      this._stopLabelFocus?.()
      this._stopLabelFocus = focusOnLabelClick(this.input, () => {
        const editor = this.getEditor?.()

        if (this.lockState() === 'disabled') return
        if (editor?.commands?.focus) editor.commands.focus()
        else editor?.focus?.()
      })

      const prop = wireModel(this.input)

      if (!prop)
        onFormReset(this.$root, this.input?.form, () => {
          if (this.isCompleted()) this.applyExternalValue(this.input.value)
        })

      if (this.$wire && prop) {
        this.$wire.$watch(prop.name, (value) => {
          if (value === this._lastSynced || !this.isCompleted()) return
          this.applyExternalValue(value)
        })

        return
      }

      this.$nextTick(() => {
        const model = this.input?._x_model

        if (!model) return

        this._modelEffect = window.Alpine.effect(() => {
          const value = model.get()

          if (value !== this._lastSynced && this.isCompleted()) this.applyExternalValue(value)
        })
      })
    },

    sync(value) {
      this._lastSynced = value
      setFieldValue(this.input, value)
    },

    lockState() {
      if (this.input?.matches(':disabled')) return 'disabled'
      if (this.input?.readOnly) return 'readonly'

      return null
    },

    followLockState(apply, toolbar = () => null) {
      const update = () => {
        const state = this.lockState()

        apply(state !== null)
        toolbar()?.toggleAttribute('inert', state !== null)

        if (state) {
          this.$root.setAttribute(dataKey('editor-state'), state)
        } else {
          this.$root.removeAttribute(dataKey('editor-state'))
        }
      }

      update()

      this._lockObserver?.disconnect()
      this._lockObserver = new MutationObserver(update)
      this._lockObserver.observe(this.input, { attributes: true, attributeFilter: ['disabled', 'readonly'] })
    },

    stopFollowingField() {
      this._stopBlur?.()
      this._stopBlur = null
      this._lockObserver?.disconnect()
      this._lockObserver = null
      this._ariaObserver?.disconnect()
      this._ariaObserver = null
      this._stopLabelFocus?.()
      this._stopLabelFocus = null

      if (this._modelEffect) window.Alpine.release(this._modelEffect)
      this._modelEffect = null
    },

    followFieldAria(target) {
      const copy = () => {
        const el = target()

        if (!el) return

        ;['aria-describedby', 'aria-invalid'].forEach((name) => {
          const value = this.input.getAttribute(name)

          if (value === null) {
            el.removeAttribute(name)
          } else if (el.getAttribute(name) !== value) {
            el.setAttribute(name, value)
          }
        })
      }

      copy()

      this._ariaObserver?.disconnect()
      this._ariaObserver = new MutationObserver(copy)
      this._ariaObserver.observe(this.input, {
        attributes: true,
        attributeFilter: ['aria-describedby', 'aria-invalid']
      })
    }
  }
}

function readAsDataURL(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.onload = () => resolve(reader.result)
    reader.onerror = () => reject(reader.error)
    reader.readAsDataURL(file)
  })
}

const FALLBACK_MESSAGES = {
  tooLarge: 'The file may not be larger than :size.',
  invalidType: 'This file type is not allowed.',
  failed: 'The file could not be uploaded.',
  expired: 'The page has expired. Reload it and try again.',
  tooManyUploads: 'Too many uploads at once. Wait a moment and try again.'
}

// Laravel's own messages for these are English and technical (CSRF token mismatch.).
const STATUS_MESSAGES = { 419: 'expired', 429: 'tooManyUploads' }

function uploadMessage(messages, key, replace = {}) {
  return format(messages?.[key] ?? FALLBACK_MESSAGES[key], replace)
}

export async function uploadEditorFile(file, { type, upload, messages = {}, signal = null } = {}) {
  if (!upload?.url) {
    return readAsDataURL(file)
  }

  if (upload.maxSize && !(type in upload.maxSize)) {
    throw new Error(uploadMessage(messages, 'invalidType'))
  }

  const limit = upload.maxSize?.[type]

  if (limit && file.size > limit * 1024) {
    throw new Error(uploadMessage(messages, 'tooLarge', { size: formatUploadSize(limit) }))
  }

  const body = new FormData()
  body.append('file', file, file.name)
  if (limit) body.append('max_size', String(limit))

  const response = await fetch(upload.url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', ...csrfHeaders(upload.url) },
    body,
    signal
  }).catch((e) => {
    throw new Error(uploadMessage(messages, 'failed'), { cause: e })
  })

  const result = await response.json().catch(() => ({}))

  if (!response.ok || !result.url) {
    const own = STATUS_MESSAGES[response.status]

    throw new Error(own ? uploadMessage(messages, own) : result.message || uploadMessage(messages, 'failed'))
  }

  return result.url
}

export function reportUploadFailed(el, error, { file, type, messages = {}, notify = true } = {}) {
  console.error('[tallkit] An upload failed.', error)

  const message = error instanceof Error && error.message ? error.message : uploadMessage(messages, 'failed')
  const event = emit(el, 'upload-failed', { error, file, type, message }, { bubbles: true, cancelable: true })

  if (event?.defaultPrevented || !notify) return message

  if (window[TOAST_CONTAINER_KEY]?.isConnected) {
    toast().error({ message })
  } else {
    window.alert(message)
  }

  return message
}
