import { dataKey } from './naming'

const PAGE_OPTIONS = {
  timezone: 'timezone',
  locale: 'locale',
  decimalSeparator: 'decimal-separator',
  thousandsSeparator: 'thousands-separator'
}

// Before the prefix, the script tag wrote data-timezone, data-load-alpine and data-tooltip; then data-tallkit-tooltip,
// the tooltip triggers' name.
const LEGACY_NAMES = { timezone: 'data-timezone' }

const ownOption = (script, name) => script?.getAttribute(dataKey(name)) ?? script?.getAttribute(`data-${name}`) ?? null

let tagOptions = null
let options = null

const names = (key) => [dataKey(PAGE_OPTIONS[key]), LEGACY_NAMES[key]].filter(Boolean)

function read(script) {
  const tooltipJson = script?.getAttribute(dataKey('tooltip-defaults')) ?? ownOption(script, 'tooltip')
  let tooltip = null

  try {
    tooltip = tooltipJson ? JSON.parse(tooltipJson) : null
  } catch {
    console.warn('[tallkit] The tooltip defaults on the script tag are not valid JSON.')
  }

  return {
    loadAlpine: ownOption(script, 'load-alpine') !== 'false',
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
