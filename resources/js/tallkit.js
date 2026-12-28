import { bootAlpine } from './alpine'
import { tallkit, exposeGlobals } from './core'
import { readScriptOptions } from './utils'

const isFirstCopy = !window.tallkit

exposeGlobals()

if (isFirstCopy) {
  const { loadAlpine, tooltip } = readScriptOptions(document.currentScript)

  if (tooltip) tallkit.tooltip.configure(tooltip)

  bootAlpine(tallkit, { load: loadAlpine })
}

export { tallkit }
