import { dataKey } from './naming'

const PAGE_OPTIONS = {
  timezone: 'timezone',
  decimalSeparator: 'decimal-separator',
  thousandsSeparator: 'thousands-separator'
}

// Before the prefix, the script tag wrote data-timezone.
const LEGACY_NAMES = { timezone: 'data-timezone' }

let tagOptions = null
let options = null

const names = (key) => [dataKey(PAGE_OPTIONS[key]), LEGACY_NAMES[key]].filter(Boolean)

function read(script) {
  let tooltip = null

  try {
    tooltip = script?.dataset.tooltip ? JSON.parse(script.dataset.tooltip) : null
  } catch {
    console.warn('[tallkit] The tooltip defaults on the script tag are not valid JSON.')
  }

  return {
    loadAlpine: script?.dataset.loadAlpine !== 'false',
    tooltip,
    ...Object.fromEntries(
      Object.keys(PAGE_OPTIONS).map((key) => [
        key,
        names(key)
          .map((name) => script?.getAttribute(name))
          .find((value) => value != null) ?? null
      ])
    )
  }
}

function readPage(key) {
  for (const name of names(key)) {
    const value = globalThis.document?.querySelector?.(`script[${name}]`)?.getAttribute(name)

    if (value != null) return value
  }

  return null
}

export function readScriptOptions(script) {
  const own = read(script)

  if (script) [tagOptions, options] = [own, null]

  return own
}

// The ESM plugin and a bundled UMD have no tag of their own, and any tag of the layout may carry each page option.
export function scriptOptions() {
  if (options) return options

  const own = tagOptions ?? read(null)
  const missing = Object.keys(PAGE_OPTIONS).filter((key) => own[key] === null)

  return (options = { ...own, ...Object.fromEntries(missing.map((key) => [key, readPage(key)])) })
}
