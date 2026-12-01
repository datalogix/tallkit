import { clamp, toNumber } from '../utils'

export function progress() {
  return {
    paint(value) {
      const percent = clamp(toNumber(value, 0), 0, 100)
      const bar = this.$root

      bar.style.transition = percent < toNumber(bar.dataset.value, 0) ? 'none' : ''
      bar.style.width = `${percent}%`
      bar.dataset.value = percent
    }
  }
}
