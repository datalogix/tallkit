import { formatNumber } from './number'

// Internal: a size in bytes in units of 1024, as TALLKit::formatFileSize() writes it: "512 B", "15.3 MB", decimals
// above bytes, and the next unit once the rounding reaches 1024.
export function formatFileSize(bytes, decimals = 1) {
  const units = ['B', 'KB', 'MB', 'GB', 'TB']
  let exponent = bytes > 0 ? Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1) : 0

  if (exponent < units.length - 1 && Number((bytes / 1024 ** exponent).toFixed(exponent ? decimals : 0)) >= 1024)
    exponent++

  const value = bytes > 0 ? bytes / Math.pow(1024, exponent) : 0

  return `${formatNumber(value, { maximumFractionDigits: exponent === 0 ? 0 : decimals })} ${units[exponent]}`
}

// Internal: 'image', 'video' or 'audio' from the MIME type, else the key of fileTypes ({ kind: [extensions] }) that
// lists the name's extension, else 'unknown'.
export function detectFileType(type, name, fileTypes = {}) {
  if (type?.startsWith('image/')) return 'image'
  if (type?.startsWith('video/')) return 'video'
  if (type?.startsWith('audio/')) return 'audio'

  const extension = name?.includes('.') ? name.split('.').pop().toLowerCase() : ''

  return Object.keys(fileTypes).find((kind) => fileTypes[kind].includes(extension)) ?? 'unknown'
}
