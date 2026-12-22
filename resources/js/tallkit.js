import { bootAlpine } from './alpine'
import { tallkit, exposeGlobals } from './core'

const script = document.currentScript
const load = script?.dataset.loadAlpine !== 'false'
const isFirstCopy = !window.tallkit

exposeGlobals()

if (isFirstCopy) {
  try {
    if (script?.dataset.tooltip) tallkit.tooltip.configure(JSON.parse(script.dataset.tooltip))
  } catch {
    console.warn('[tallkit] The tooltip defaults on the script tag are not valid JSON.')
  }

  bootAlpine(tallkit, { load })
}

// The UMD bundle's export; the page reads it as window.tallkit.
export { tallkit }
