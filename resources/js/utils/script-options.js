import { dataKey } from './naming'

const PAGE_OPTIONS = {
  timezone: 'timezone',
  decimalSeparator: 'decimal-separator',
  thousandsSeparator: 'thousands-separator'
}

let tagOptions = null
let options = null

function read(script) {
  const value = (name) => script?.getAttribute(dataKey(name)) ?? script?.getAttribute(`data-${name}`) ?? null
  let tooltip = null

  try {
    tooltip = script?.dataset.tooltip ? JSON.parse(script.dataset.tooltip) : null
  } catch {
    console.warn('[tallkit] The tooltip defaults on the script tag are not valid JSON.')
  }

  return {
    loadAlpine: script?.dataset.loadAlpine !== 'false',
    tooltip,
    ...Object.fromEntries(Object.entries(PAGE_OPTIONS).map(([key, name]) => [key, value(name)]))
  }
}

function readPage() {
  return read(
    globalThis.document?.querySelector?.(
      Object.values(PAGE_OPTIONS)
        .flatMap((name) => [`script[${dataKey(name)}]`, `script[data-${name}]`])
        .join(', ')
    )
  )
}

export function readScriptOptions(script) {
  const own = read(script)

  if (script) [tagOptions, options] = [own, null]

  return own
}

// The ESM plugin and a bundled UMD have no tag of their own, and any tag of the layout may carry the page options.
export function scriptOptions() {
  if (options) return options
  if (!tagOptions) return (options = readPage())

  const missing = Object.keys(PAGE_OPTIONS).filter((key) => tagOptions[key] === null)
  const page = missing.length ? readPage() : {}

  return (options = { ...tagOptions, ...Object.fromEntries(missing.map((key) => [key, page[key]])) })
}
