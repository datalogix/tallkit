import { dataKey } from './naming'

const regions = {}

// tallkit.announce(): reads text through a visually hidden live region per priority ('polite' or 'assertive'),
// moved into the open modal dialog so it is heard there. Texts sent within 50ms are read as one message.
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

  region._tallkitPending = [...(region._tallkitPending ?? []), String(text)]
  region.textContent = ''
  clearTimeout(region._tallkitTimer)
  region._tallkitTimer = setTimeout(() => {
    const pending = region._tallkitPending

    region.textContent =
      pending.length > 1 ? pending.map((part) => (/[.!?…]$/.test(part) ? part : `${part}.`)).join(' ') : pending[0]
    region._tallkitPending = []
  }, 50)
}
