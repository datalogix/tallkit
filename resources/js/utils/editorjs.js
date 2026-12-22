const KEPT_BLOCKS = ['code', 'raw']

function sanitizeValue(value, sanitize, key = '') {
  if (typeof value === 'string') {
    if (['embed', 'source'].includes(key)) return /^https?:/i.test(value) ? value : ''
    if (/url$/i.test(key)) return /^(https?:|data:image\/)/i.test(value) ? value : ''

    return sanitize(value)
  }

  if (Array.isArray(value)) return value.map((item) => sanitizeValue(item, sanitize))

  if (value && typeof value === 'object')
    return Object.fromEntries(Object.entries(value).map(([name, item]) => [name, sanitizeValue(item, sanitize, name)]))

  return value
}

function hostOf(url) {
  try {
    return new URL(url).hostname
  } catch {
    return null
  }
}

function isServiceEmbed({ service, embed } = {}, services) {
  if (!embed) return false
  if (!services) return true

  const host = hostOf(services[service]?.embedUrl)

  return host !== null && hostOf(embed) === host
}

// Internal: Editor.js data with every string run through sanitize, except in code and raw blocks; URL fields keep
// only http(s) (and data:image for *url keys), and an embed block is dropped unless its URL is on the host of its
// service's embedUrl in services (any embed is kept when services is not given).
export function sanitizeEditorjsData(data, sanitize, services) {
  return {
    ...data,
    blocks: data.blocks
      .map((block) =>
        KEPT_BLOCKS.includes(block?.type) ? block : { ...block, data: sanitizeValue(block?.data, sanitize) }
      )
      .filter((block) => block.type !== 'embed' || isServiceEmbed(block.data, services))
  }
}
