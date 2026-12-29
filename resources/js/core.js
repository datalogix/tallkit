import { install } from './alpine'
import { appearance } from './appearance'
import { confirm } from './confirm'
import { consent } from './consent'
import { toast } from './toast'
import { tooltip } from './tooltip'
import {
  announce,
  choice,
  copyText,
  emit,
  eventName,
  format,
  formatMoney,
  loadScript,
  loadStyle,
  markPlatform,
  onLivewireNavigated
} from './utils'

export const tallkit = {
  announce,
  choice,
  format,
  copy: (text) => copyText(text),
  formatMoney,
  plugin,
  appearance,
  confirm,
  consent,
  toast,
  tooltip,
  loadScript,
  loadStyle,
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

  modals: () => {
    return {
      close: () => {
        emit(document, eventName('modal-close'))
      }
    }
  }
}

export function exposeGlobals() {
  if (window.tallkit) {
    return
  }

  window.TALLKit = window.tallkit = tallkit

  markPlatform()
  onLivewireNavigated(() => markPlatform())

  emit(document, eventName('init'))
}

export function plugin(Alpine) {
  if (window.tallkit && window.tallkit !== tallkit) return window.tallkit.plugin?.(Alpine)

  exposeGlobals()
  install(Alpine, tallkit)
}
