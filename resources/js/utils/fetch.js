// Internal: calls fn(request), request being fetch, and calls it again up to retries times, waiting delay ms more
// each time, only when request failed on the network (a TypeError) or timed out; an HTTP error status is not retried.
// Stops on signal's abort.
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
