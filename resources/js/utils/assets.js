const scripts = new Map()

// Internal: the CSP nonce of the page's first script that has one, or null.
export const pageNonce = () => document.querySelector('script[nonce]')?.nonce || null

// tallkit.loadScript(): adds a <script> with the page's nonce once and resolves on load; a script already on the page
// is waited for, not added again. An array loads in order (integrity may be an array too). A failed load can retry.
export async function loadScript(src, { integrity, crossorigin } = {}) {
  if (Array.isArray(src)) {
    return src.reduce(
      (p, s, i) =>
        p.then(async (events) => [...events, await loadScript(s, { integrity: [].concat(integrity)[i], crossorigin })]),
      Promise.resolve([])
    )
  }

  if (scripts.has(src)) {
    return scripts.get(src)
  }

  const promise = new Promise((resolve, reject) => {
    const existing = findElement('script', 'src', src)

    if (existing) {
      waitForExisting(existing, resolve, (e) => {
        scripts.delete(src)
        reject(e)
      })
      return
    }

    const script = document.createElement('script')
    const nonce = pageNonce()
    script.src = src
    if (integrity) script.integrity = integrity
    if (integrity || crossorigin) script.crossOrigin = crossorigin ?? 'anonymous'
    if (nonce) script.nonce = nonce
    script.onload = resolve
    script.onerror = (e) => {
      scripts.delete(src)
      script.remove()
      reject(new Error(`Failed to load ${src}`, { cause: e }))
    }
    document.head.appendChild(script)
  })

  scripts.set(src, promise)
  return promise
}

// Internal: loads a library's script and style unless check() says it is already defined, then the extra scripts and
// styles; throws when the script loaded but check() is still false.
export async function loadRemoteAssets(check, scriptSrc, styleHref, extra = {}) {
  if (!check() || [].concat(scriptSrc).some((src) => scripts.has(src))) {
    await Promise.all([loadScript(scriptSrc), styleHref && loadStyle(styleHref)])

    if (!check()) {
      throw new Error(`${[].concat(scriptSrc).join(', ')} loaded without defining the library`)
    }
  }

  await Promise.all([loadScript(extra.scripts ?? []), loadStyle(extra.styles ?? [])])
}

const modules = new Map()

// Internal: import()s an ES module URL once (an array in parallel); a failed import can be retried.
export async function loadRemoteModule(src) {
  if (Array.isArray(src)) {
    return Promise.all(src.map((s) => loadRemoteModule(s)))
  }

  if (modules.has(src)) {
    return modules.get(src)
  }

  const promise = import(/* @vite-ignore */ src).catch((e) => {
    modules.delete(src)
    throw e
  })

  modules.set(src, promise)
  return promise
}

const styles = new Map()

// tallkit.loadStyle(): as loadScript() for a stylesheet; an array loads in parallel.
export function loadStyle(href, { integrity, crossorigin } = {}) {
  if (Array.isArray(href)) {
    return Promise.all(href.map((s, i) => loadStyle(s, { integrity: [].concat(integrity)[i], crossorigin })))
  }

  if (styles.has(href)) {
    return styles.get(href)
  }

  const promise = new Promise((resolve, reject) => {
    const existing = findElement('link[rel="stylesheet"]', 'href', href)

    if (existing) {
      waitForExisting(existing, resolve, (e) => {
        styles.delete(href)
        reject(e)
      })
      return
    }

    const link = document.createElement('link')
    const nonce = pageNonce()
    link.rel = 'stylesheet'
    link.href = href
    if (integrity) link.integrity = integrity
    if (integrity || crossorigin) link.crossOrigin = crossorigin ?? 'anonymous'
    if (nonce) link.nonce = nonce
    link.onload = resolve
    link.onerror = (e) => {
      styles.delete(href)
      link.remove()
      reject(new Error(`Failed to load ${href}`, { cause: e }))
    }
    document.head.appendChild(link)
  })

  styles.set(href, promise)
  return promise
}

function findElement(selector, attribute, value) {
  return Array.from(document.querySelectorAll(selector)).find((el) => el.getAttribute(attribute) === value) ?? null
}

function waitForExisting(el, resolve, reject) {
  if (document.readyState === 'complete') {
    resolve(new Event('load'))
    return
  }

  const done = (event) => {
    el.removeEventListener('load', done)
    el.removeEventListener('error', fail)
    window.removeEventListener('load', done)
    resolve(event)
  }

  const fail = (event) => {
    el.removeEventListener('load', done)
    el.removeEventListener('error', fail)
    window.removeEventListener('load', done)
    reject(event)
  }

  el.addEventListener('load', done)
  el.addEventListener('error', fail)

  window.addEventListener('load', done)
}
