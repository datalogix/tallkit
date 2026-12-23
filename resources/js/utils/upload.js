import { formatFileSize } from './file'
import { toast } from '../toast'
import { emit } from './event'
import { TOAST_CONTAINER_KEY } from './naming'

function readAsDataURL(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.onload = () => resolve(reader.result)
    reader.onerror = () => reject(reader.error)
    reader.readAsDataURL(file)
  })
}

export function getCsrfToken() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

export function csrfHeaders(url) {
  if (new URL(url, window.location.href).origin !== window.location.origin) return {}

  const token = getCsrfToken()
  if (token) return { 'X-XSRF-TOKEN': token }

  const meta = document.querySelector('meta[name="csrf-token"]')?.content

  return meta ? { 'X-CSRF-TOKEN': meta } : {}
}

function text(messages, key, replace = {}) {
  const fallback = {
    tooLarge: 'The file may not be larger than :size.',
    invalidType: 'This file type is not allowed.',
    failed: 'The file could not be uploaded.'
  }

  return Object.entries(replace).reduce(
    (result, [name, value]) => result.replaceAll(`:${name}`, value),
    messages?.[key] ?? fallback[key]
  )
}

export async function uploadEditorFile(file, type, upload, messages = {}, signal = null) {
  if (!upload?.url) {
    return readAsDataURL(file)
  }

  if (upload.maxSize && !(type in upload.maxSize)) {
    throw new Error(text(messages, 'invalidType'))
  }

  const limit = upload.maxSize?.[type]

  if (limit && file.size > limit * 1024) {
    throw new Error(text(messages, 'tooLarge', { size: formatFileSize(limit * 1024) }))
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
    throw new Error(text(messages, 'failed'), { cause: e })
  })

  const result = await response.json().catch(() => ({}))

  if (!response.ok || !result.url) {
    throw new Error(result.message || text(messages, 'failed'))
  }

  return result.url
}

export function reportUploadFailed(el, error, file, type, messages = {}, notify = true) {
  console.error('[tallkit] An upload failed.', error)

  const message = error instanceof Error && error.message ? error.message : text(messages, 'failed')
  const event = emit(el, 'upload-failed', { error, file, type, message }, { bubbles: true, cancelable: true })

  if (event?.defaultPrevented || !notify) return message

  if (window[TOAST_CONTAINER_KEY]?.isConnected) {
    toast().error({ message })
  } else {
    window.alert(message)
  }

  return message
}
