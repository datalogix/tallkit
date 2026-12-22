import {
  announce,
  eventName,
  startTimeout,
  toMilliseconds,
  readingDuration,
  bind,
  queryData,
  dataSelector
} from '../utils'
import { dismissible } from '../mixins/dismissible'

let navigating = false
document.addEventListener('livewire:navigating', () => (navigating = true))
document.addEventListener('livewire:navigated', () => (navigating = false))

// tk:alert: announces itself when it shows after the page loaded, and closes after `duration` (milliseconds, "5s",
// or true for the text's reading time), paused while the tab is hidden and, with pauseOnHover, under the mouse.
export function alertComponent({ duration: given = 0, pauseOnHover = false } = {}) {
  const _dismissible = dismissible('collapse')
  let duration = 0

  return {
    ..._dismissible,

    timeoutId: null,

    remaining: 0,
    startedAt: 0,

    pauseReasons: new Set(),

    progressValue: 100,
    progressAnimation: null,
    visibilityHandler: null,

    state: 'idle',

    init() {
      _dismissible.init.call(this)

      const live = this.$root.getAttribute('aria-live')
      const text = this.$root.textContent.replace(/\s+/g, ' ').trim()

      if (
        document.readyState === 'complete' &&
        !navigating &&
        ['polite', 'assertive'].includes(live) &&
        this.$root.checkVisibility() &&
        !this.$root.parentElement?.closest(dataSelector('alert'))
      ) {
        announce(text, live)
      }

      duration = given === true ? readingDuration('', text) : toMilliseconds(given)

      this.remaining = duration

      this.startTimer()

      this.visibilityHandler = this.handleVisibility.bind(this)
      document.addEventListener('visibilitychange', this.visibilityHandler)

      if (document.hidden) this.pause('visibility')

      bind(this.$root, {
        ...(pauseOnHover
          ? {
              ['@pointerenter']: (event) => event.pointerType === 'mouse' && this.pause('hover'),
              ['@pointerleave']: (event) => event.pointerType === 'mouse' && this.resume('hover')
            }
          : {}),

        ['@focusin']: () => this.pause('focus'),
        ['@focusout']: (event) => {
          if (!this.$root.contains(event.relatedTarget)) this.resume('focus')
        },

        [`@${eventName('pause')}`]: () => this.pause('external'),
        [`@${eventName('resume')}`]: () => this.resume('external'),

        ['@restored.self']: () => this.$nextTick(() => this.restart())
      })
    },

    startTimer() {
      if (!duration || this.remaining <= 0 || this.timeoutId || this.state === 'dismissing') return

      this.state = 'running'
      this.startedAt = Date.now()

      this.timeoutId = startTimeout(() => this.dismiss('timeout'), this.remaining, duration)

      this.trackProgress()
    },

    trackProgress() {
      const bar = queryData(queryData(this.$root, 'alert-progress'), 'progress-bar')

      if (!bar?.animate) return

      if (this.progressAnimation?.playState === 'paused') {
        this.progressAnimation.play()
        return
      }

      this.stopProgress()

      this.progressAnimation = bar.animate([{ width: `${(this.remaining / duration) * 100}%` }, { width: '0%' }], {
        duration: this.remaining,
        easing: 'linear',
        fill: 'forwards'
      })
    },

    stopProgress() {
      this.progressAnimation?.cancel()
      this.progressAnimation = null
    },

    pause(reason = 'manual') {
      this.pauseReasons.add(reason)

      if (!this.timeoutId) return

      const elapsed = Date.now() - this.startedAt
      this.remaining = Math.max(this.remaining - elapsed, 0)

      clearTimeout(this.timeoutId)
      this.timeoutId = null

      this.state = 'paused'

      this.progressAnimation?.pause()
    },

    resume(reason = 'manual') {
      if (!this.pauseReasons.delete(reason)) return

      if (this.pauseReasons.size > 0) return
      if (this.state !== 'paused' || this.remaining <= 0) return

      this.startTimer()
    },

    restart() {
      if (this.timeoutId) clearTimeout(this.timeoutId)

      this.timeoutId = null
      this.remaining = duration
      this.state = 'idle'
      this.pauseReasons.clear()
      this.stopProgress()

      this.startTimer()

      if (document.hidden) this.pause('visibility')
    },

    handleVisibility() {
      if (document.hidden) {
        this.pause('visibility')
      } else {
        this.resume('visibility')
      }
    },

    beforeDismiss() {
      this.state = 'dismissing'
      this.remaining = 0

      this.progressAnimation?.pause()

      if (this.timeoutId) {
        clearTimeout(this.timeoutId)
        this.timeoutId = null
      }
    },

    destroy() {
      this.stopProgress()

      if (this.timeoutId) {
        clearTimeout(this.timeoutId)
        this.timeoutId = null
      }

      if (this.visibilityHandler) {
        document.removeEventListener('visibilitychange', this.visibilityHandler)
        this.visibilityHandler = null
      }

      _dismissible.destroy.call(this)

      this.pauseReasons.clear()
      this.state = 'idle'
    }
  }
}
