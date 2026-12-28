import { dataKey } from './naming'

const regions = {}
const pending = {}
const timers = {}

export function announce(text, priority = 'polite') {
  if (!text || typeof document === 'undefined') return

  let region = regions[priority]
  const host = [...document.querySelectorAll('dialog:modal')].pop() ?? document.body

  if (!region) {
    region = regions[priority] = document.createElement('div')
    region.setAttribute('aria-live', priority)
    region.setAttribute('aria-atomic', 'true')
    region.setAttribute(dataKey('announcer'), priority)
    region.style.cssText =
      'position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0'
  }

  if (region.parentNode !== host) host.appendChild(region)

  pending[priority] = [...(pending[priority] ?? []), String(text)]
  region.textContent = ''
  clearTimeout(timers[priority])
  timers[priority] = setTimeout(() => {
    const parts = pending[priority]

    region.textContent =
      parts.length > 1 ? parts.map((part) => (/[.!?…]$/.test(part) ? part : `${part}.`)).join(' ') : parts[0]
    pending[priority] = []
  }, 50)
}
