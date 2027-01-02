import { formatNumber } from './number'

export function formatFileSize(bytes, decimals = 1) {
  const units = ['B', 'KB', 'MB', 'GB', 'TB']
  let exponent = bytes > 0 ? Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1) : 0

  if (exponent < units.length - 1 && Number((bytes / 1024 ** exponent).toFixed(exponent ? decimals : 0)) >= 1024)
    exponent++

  const value = bytes > 0 ? bytes / Math.pow(1024, exponent) : 0

  return `${formatNumber(value, { maximumFractionDigits: exponent === 0 ? 0 : decimals })} ${units[exponent]}`
}

// The same as formatUploadSize() in InteractsWithUpload.php: a limit floored, never more than it allows.
export function formatUploadSize(kilobytes) {
  const units = ['KB', 'MB', 'GB', 'TB']
  let size = kilobytes
  let index = 0

  for (; size / 1024 >= 1 && index < units.length - 1; index++) size /= 1024

  size = size < 10 ? Math.floor(size * 10) / 10 : Math.floor(size)

  return `${formatNumber(size, { maximumFractionDigits: 1 })} ${units[index]}`
}

export function fileType(name, type, fileTypes = {}) {
  if (type?.startsWith('image/')) return 'image'
  if (type?.startsWith('video/')) return 'video'
  if (type?.startsWith('audio/')) return 'audio'

  const extension = name?.includes('.') ? name.split('.').pop().toLowerCase() : ''

  return Object.keys(fileTypes).find((kind) => fileTypes[kind].includes(extension)) ?? 'unknown'
}

export async function readTextPrefix(response, maxBytes) {
  const decoder = new TextDecoder()
  const reader = response.body?.getReader()

  if (!reader) {
    const text = await response.text()

    return { text: text.slice(0, maxBytes), truncated: text.length > maxBytes }
  }

  let text = ''
  let read = 0

  for (;;) {
    const { done, value } = await reader.read()

    if (done) return { text: text + decoder.decode(), truncated: false }

    const room = maxBytes - read

    if (value.byteLength > room) {
      reader.cancel().catch(() => {})

      // A cut in the middle of a multi-byte character is dropped instead of shown as U+FFFD.
      return { text: text + decoder.decode(value.subarray(0, room), { stream: true }), truncated: true }
    }

    read += value.byteLength
    text += decoder.decode(value, { stream: true })
  }
}
