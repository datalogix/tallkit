import { clamp, toNumber } from '../utils'

// A tk:progress bar bound to a variable: paint(value) sets its width in percent (0 to 100), without the transition
// when it goes back.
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
