import { install } from './alpine'
import { appearance } from './appearance'
import { confirm } from './confirm'
import { consent } from './consent'
import { toast } from './toast'
import { tooltip } from './tooltip'
import { announce, copyText, emit, eventName, formatMoney, loadScript, loadStyle, markPlatform } from './utils'

// The public API, window.tallkit (also window.TALLKit), the $tallkit/$tk magics and the tallkit store: the same
// object. Members are listed in docs/guides/javascript.md.
export const tallkit = {
  // Reads a text through the shared live region; 'assertive' for something urgent.
  announce,
  // Copies a text to the clipboard (plain HTTP included) and resolves to whether it was copied.
  copy: (text) => copyText(text),
  // An amount of money as text, as TALLKit::formatMoney() writes it.
  formatMoney,
  // Registers the package on an Alpine instance (the ESM default export).
  plugin,
  // Light and dark mode: made reactive when the package is installed on Alpine.
  appearance,
  // Asks a question in the tk:confirm dialog (window.confirm() without it) and resolves to a boolean.
  confirm,
  // Records Google consent; consent.state() and consent.open() read and reopen the choice.
  consent,
  // Shows a toast and returns its id; with no arguments, the per-type shortcuts.
  toast,
  // configure(), show(), hide() and refresh() for the tooltips.
  tooltip,
  // Adds a <script> once (an array in order) and resolves when it loads.
  loadScript,
  // Adds a stylesheet once and resolves when it loads.
  loadStyle,
  // show() and close() reach every modal with that name on the page, through document events.
  modal: (name) => {
    return {
      show: () => {
        emit(document, eventName('modal-show'), { name })
      },

      close: () => {
        emit(document, eventName('modal-close'), { name })
      }
    }
  },

  // close() closes every open modal.
  modals: () => {
    return {
      close: () => {
        emit(document, eventName('modal-close'))
      }
    }
  }
}

// Internal: sets window.tallkit/TALLKit, marks the platform and dispatches tallkit:init, once: a second copy of the
// script keeps the first one's object.
export function exposeGlobals() {
  if (window.tallkit) {
    return
  }

  window.TALLKit = window.tallkit = tallkit

  markPlatform()
  document.addEventListener('livewire:navigated', () => markPlatform())

  emit(document, eventName('init'))
}

// The ESM plugin: Alpine.plugin(tallkit). When another copy (the injected script tag) already set window.tallkit,
// it hands over to that copy, so this module's object stays unused.
export function plugin(Alpine) {
  if (window.tallkit && window.tallkit !== tallkit) return window.tallkit.plugin?.(Alpine)

  exposeGlobals()
  install(Alpine, tallkit)
}
