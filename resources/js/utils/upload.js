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

// Internal: Laravel's XSRF-TOKEN cookie, decoded, or null.
export function getCsrfToken() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

// Internal: the CSRF header for a request to url: X-XSRF-TOKEN from the cookie, else X-CSRF-TOKEN from the
// csrf-token meta; none for another origin, so the token never leaves the app.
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

// Internal: uploads an editor's image or video to upload.url (POST /tallkit/upload) and resolves to its URL, after
// checking type and size against upload.maxSize (KB by type); without upload.url, resolves to a data: URL. Throws an
// Error with the translated message from messages.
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

// Internal: logs a failed upload and dispatches a cancelable, bubbling upload-failed event on el; unless it is
// canceled or notify is false, shows the message as an error toast (alert() without the toast area). Returns it.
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
