import { dataKey } from './naming'

const PAGE_OPTIONS = ['timezone', 'decimal-separator', 'thousands-separator']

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
    timezone: value('timezone'),
    decimalSeparator: value('decimal-separator'),
    thousandsSeparator: value('thousands-separator')
  }
}

export function readScriptOptions(script) {
  return (options = read(script))
}

// Without the package's own tag (the ESM plugin), any tag of the layout may carry them.
export function scriptOptions() {
  return (options ??= read(
    globalThis.document?.querySelector?.(
      PAGE_OPTIONS.flatMap((name) => [`script[${dataKey(name)}]`, `script[data-${name}]`]).join(', ')
    )
  ))
}
