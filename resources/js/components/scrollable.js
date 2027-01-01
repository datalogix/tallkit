import { watchScrollRegion } from '../utils'

export function scrollable({ label = '' } = {}) {
  return {
    _stopScrollRegion: null,

    init() {
      this._stopScrollRegion = watchScrollRegion(this.$el, label)
    },

    destroy() {
      this._stopScrollRegion?.()
    }
  }
}
