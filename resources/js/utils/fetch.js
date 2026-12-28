export async function fetchWithRetry(fn, { retries = 1, delay = 500, signal = null } = {}) {
  const failed = new WeakSet()
  const request = (...args) =>
    fetch(...args).catch((e) => {
      if (e instanceof TypeError) failed.add(e)
      throw e
    })

  for (let attempt = 0; ; attempt++) {
    try {
      return await fn(request)
    } catch (e) {
      if (attempt >= retries || signal?.aborted || !(failed.has(e) || e?.name === 'TimeoutError')) throw e

      await new Promise((resolve, reject) => {
        const abort = () => {
          clearTimeout(timer)
          reject(signal.reason)
        }
        const timer = setTimeout(
          () => {
            signal?.removeEventListener('abort', abort)
            resolve()
          },
          delay * (attempt + 1)
        )

        signal?.addEventListener('abort', abort, { once: true })
      })
    }
  }
}

function getCsrfToken() {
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
