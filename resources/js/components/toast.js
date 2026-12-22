import {
  TOAST_CONTAINER_KEY,
  TOAST_QUEUE_KEY,
  TOAST_READY_KEY,
  announce,
  bind,
  dataSelector,
  eventName,
  focusTargetOutside,
  generateId,
  queryData,
  readingDuration,
  safeUrl,
  toMilliseconds
} from '../utils'
import { sendToastEvent } from '../toast'

// The toast area tk:html renders: shows the `flashed` toasts and those sent through tallkit.toast(); only one area
// is live on a page. `texts` are the translated defaults of promise() and the loading type.
export function toast({ flashed = [], texts = {} } = {}) {
  texts = { loading: 'Loading...', success: 'Success!', error: 'Error!', ...texts }

  let pageVisible = true
  let userActive = true
  let idleTimer = null
  const listeners = []

  return {
    toasts: [],

    init() {
      const active = window[TOAST_CONTAINER_KEY]

      if (active && active !== this.$el && active.isConnected) {
        console.warn('[tallkit] There is already a <tk:toast> on the page: this one stays inert.')
        flashed.forEach((detail) => sendToastEvent(eventName('toast'), detail))
        return
      }

      window[TOAST_CONTAINER_KEY] = this.$el

      bind(this.$el, {
        [`@${eventName('toast')}.document`](e) {
          this.addToast(e.detail)
        },
        [`@${eventName('toast-close')}.document`](e) {
          this.removeToast(e.detail.id)
        }
      })

      window[TOAST_READY_KEY] = true
      ;(window[TOAST_QUEUE_KEY] ?? []).forEach(({ event, detail, promise, messages }) => {
        if (promise) this.promise(promise, messages)
        if (event === eventName('toast')) this.addToast(detail)
        if (event === eventName('toast-close')) this.removeToast(detail.id)
      })
      window[TOAST_QUEUE_KEY] = []

      flashed.forEach((detail) => this.addToast(detail))

      this.initAttentionListeners()
    },

    initAttentionListeners() {
      pageVisible = !document.hidden

      let ticking = false

      const resetIdleTimer = () => {
        clearTimeout(idleTimer)
        idleTimer = setTimeout(() => {
          userActive = false
          this.syncAttention()
        }, 10000)
      }

      const markActive = () => {
        if (ticking) return
        ticking = true

        requestAnimationFrame(() => {
          userActive = true
          resetIdleTimer()
          this.syncAttention()
          ticking = false
        })
      }

      const add = (target, event, handler, options) => {
        target.addEventListener(event, handler, options)
        listeners.push(() => target.removeEventListener(event, handler, options))
      }

      add(document, 'visibilitychange', () => {
        pageVisible = !document.hidden
        this.syncAttention()
      })

      ;['pointermove', 'pointerdown', 'keydown', 'wheel'].forEach((event) => {
        add(window, event, markActive, { passive: true })
      })

      resetIdleTimer()
    },

    destroy() {
      listeners.forEach((off) => off())
      clearTimeout(idleTimer)

      if (window[TOAST_CONTAINER_KEY] === this.$el) {
        window[TOAST_CONTAINER_KEY] = null
        window[TOAST_READY_KEY] = false
      }
    },

    syncAttention() {
      const shouldRun = pageVisible && userActive

      this.toasts.forEach((toast) => {
        if (!toast.duration || !toast.attentionAware) return

        if (shouldRun && toast.pausedByAttention) {
          toast.resume('attention')
        }

        if (!shouldRun && !toast.pausedByAttention) {
          toast.pause('attention')
        }
      })
    },

    addToast(props) {
      const currentToast = props.id ? this.toasts.find((t) => t.id === props.id) : null

      if (currentToast) {
        if (currentToast.closing) {
          clearTimeout(currentToast.removal)
          Object.assign(currentToast, { closing: false, visible: true })
          this.updateToast(currentToast.id, props)
          currentToast.restart()

          return currentToast
        }

        return this.updateToast(currentToast.id, props)
      }

      const position = normalizePosition(props.position)
      const maxStack = props.maxStack ?? 5

      if (maxStack !== false) {
        const sameSlot = this.toasts.filter((t) => t.position === position && !t.closing)

        if (sameSlot.length >= maxStack) {
          const oldest = sameSlot.slice().sort((a, b) => a.createdAt - b.createdAt)[0]

          if (oldest) {
            this.removeToast(oldest.id)
          }
        }
      }

      const toast = createToast(props, position, this)

      this.toasts.push(toast)
      this.announce(toast)

      this.$nextTick(() => {
        toast.visible = true
        toast.start()

        this.syncAttention()
      })

      return toast
    },

    updateToast(id, data) {
      const toast = this.toasts.find((t) => t.id === id)
      if (!toast) return

      const allowed = [
        'title',
        'message',
        'type',
        'size',
        'duration',
        'position',
        'attentionAware',
        'progress',
        'pauseOnHover',
        'swipe',
        'invert',
        'actions'
      ]

      for (const key in data) {
        if (!allowed.includes(key) || key === 'duration') continue
        toast[key] =
          key === 'actions'
            ? normalizeActions(data[key])
            : key === 'position'
              ? normalizePosition(data[key])
              : data[key]
      }

      if ('title' in data || 'message' in data) {
        toast.html = data.html === true
      }

      toast.resetSwipe()

      if ('title' in data || 'message' in data || 'type' in data) {
        this.announce(toast)
      }

      if (data.duration !== undefined) {
        toast.duration = resolveDuration(data.duration, toast.title, toast.message, toast.actions?.length > 0)
        toast.restart()
      }

      return toast
    },

    announce(toast) {
      const text = (value) =>
        toast.html
          ? new DOMParser().parseFromString(String(value ?? ''), 'text/html').body.textContent
          : String(value ?? '')
      const words = [text(toast.title), text(toast.message)]
        .map((part) => part.trim())
        .filter(Boolean)
        .join('. ')

      announce(words, ['error', 'warning'].includes(toast.type) ? 'assertive' : 'polite')
    },

    showContent(el, value, html) {
      if (html) {
        el.innerHTML = value ?? ''
      } else {
        el.textContent = value ?? ''
      }
    },

    removeToast(id) {
      const toast = this.toasts.find((t) => t.id === id)
      if (!toast) return

      const el = queryData(document, 'toast-id', id)
      const focusTarget = el?.contains(document.activeElement) ? focusTargetOutside(el) : null

      toast.stop()
      toast.visible = false
      toast.closing = true

      focusTarget?.focus({ preventScroll: true })

      toast.removal = setTimeout(() => {
        this.toasts = this.toasts.filter((t) => t !== toast)
      }, 300)
    },

    getToastsByPosition(position) {
      return this.toasts.filter((t) => t.position === position)
    },

    notify(props) {
      return this.addToast(props)
    },

    success(message, props = {}) {
      return this.notify({
        title: message,
        type: 'success',
        ...props
      })
    },

    error(message, props = {}) {
      return this.notify({
        title: message,
        type: 'error',
        ...props
      })
    },

    info(message, props = {}) {
      return this.notify({
        title: message,
        type: 'info',
        ...props
      })
    },

    warning(message, props = {}) {
      return this.notify({
        title: message,
        type: 'warning',
        ...props
      })
    },

    loading(message, props = {}) {
      return this.notify({
        title: message,
        type: 'loading',
        duration: false,
        progress: false,
        swipe: false,
        ...props
      })
    },

    group(props, key) {
      const existing = this.toasts.find((t) => t.groupKey === key && !t.closing)

      if (existing) {
        existing.count = (existing.count || 1) + 1

        existing.meta = {
          ...(existing.meta || {}),
          count: existing.count
        }

        existing.resetSwipe()
        existing.restart()
        this.announce(existing)

        return existing
      }

      return this.addToast({
        ...props,
        groupKey: key,
        count: 1,
        meta: { count: 1 }
      })
    },

    promise(promise, messages = {}) {
      const toast = this.loading(messages.loading ?? texts.loading)
      const resolveMessage = (msg, data) => (typeof msg === 'function' ? msg(data) : msg)

      promise
        .then((data) => {
          if (!this.toasts.find((t) => t.id === toast.id)) return

          this.updateToast(toast.id, {
            title: resolveMessage(messages.success, data) ?? texts.success,
            type: 'success',
            duration: readingDuration(resolveMessage(messages.success, data)),
            progress: true,
            swipe: true
          })
        })
        .catch((error) => {
          if (!this.toasts.find((t) => t.id === toast.id)) return

          this.updateToast(toast.id, {
            title: resolveMessage(messages.error, error) ?? texts.error,
            type: 'error',
            duration: readingDuration(resolveMessage(messages.error, error)) * 1.3,
            progress: true,
            swipe: true
          })
        })

      return promise
    },

    queue(props, max = 3) {
      const visible = this.toasts.filter((t) => t.visible)

      if (visible.length >= max) {
        const oldest = visible.slice().sort((a, b) => a.createdAt - b.createdAt)[0]
        this.removeToast(oldest.id)
      }

      return this.addToast(props)
    },

    dedupe(props, windowMs = 2000) {
      const now = Date.now()

      const exists = this.toasts.find(
        (t) => !t.closing && t.title === props.title && t.type === props.type && now - t.createdAt < windowMs
      )

      if (exists) {
        return exists
      }

      return this.addToast(props)
    }
  }
}

function createToast(props, position, manager) {
  const duration = resolveDuration(props.duration, props.title, props.message, props.actions?.length > 0)

  return window.Alpine.reactive({
    createdAt: Date.now(),
    ...props,
    id: props.id ?? generateId('toast'),
    duration,
    position,

    html: props.html === true,
    attentionAware: props.attentionAware ?? true,
    progress: props.progress ?? true,
    pauseOnHover: props.pauseOnHover ?? true,
    swipe: props.swipe ?? true,
    actions: normalizeActions(props.actions),

    visible: false,

    ...toastCountdown(duration, manager),
    ...toastSwipe(manager)
  })
}

const PAUSED_BY = { hover: 'pausedByHover', focus: 'pausedByFocus', attention: 'pausedByAttention' }

function toastCountdown(duration, manager) {
  let remaining = duration
  let startedAt = 0
  let pausedAt = null
  let timer = null
  let animation = null

  const bar = (id) => queryData(document, 'toast-id', id)?.querySelector(dataSelector('toast-progress'))

  return {
    total: duration,
    pausedByHover: false,
    pausedByFocus: false,
    pausedByAttention: false,

    start() {
      if (!this.duration) return

      startedAt = performance.now()
      timer = setTimeout(() => manager.removeToast(this.id), remaining)

      if (animation?.playState === 'paused') {
        animation.play()
        return
      }

      animation =
        bar(this.id)?.animate?.([{ transform: `scaleX(${remaining / this.total})` }, { transform: 'scaleX(0)' }], {
          duration: remaining,
          easing: 'linear',
          fill: 'forwards'
        }) ?? null
    },

    pause(reason = 'attention') {
      this[PAUSED_BY[reason] ?? PAUSED_BY.attention] = true

      if (!this.duration || pausedAt) return

      pausedAt = performance.now()
      if (timer) remaining = Math.max(remaining - (pausedAt - startedAt), 0)

      this.stop()
    },

    resume(reason = 'attention') {
      this[PAUSED_BY[reason] ?? PAUSED_BY.attention] = false

      if (this.pausedByHover || this.pausedByFocus || this.pausedByAttention) return
      if (!pausedAt) return

      pausedAt = null
      this.start()
    },

    stop() {
      clearTimeout(timer)
      timer = null
      animation?.pause()
    },

    restart() {
      this.stop()
      animation?.cancel()
      animation = null

      pausedAt = null
      remaining = this.total = this.duration

      if (!this.visible || !this.duration) return

      this.start()

      if (this.pausedByHover) this.pause('hover')
      if (this.pausedByFocus) this.pause('focus')
      if (this.pausedByAttention) this.pause('attention')

      manager.syncAttention()
    }
  }
}

function toastSwipe(manager) {
  return {
    swiping: false,
    startX: 0,
    startY: 0,
    currentX: 0,
    currentY: 0,
    lockDirection: null,

    onPointerDown(e) {
      if (!this.swipe) return

      this.swiping = true
      this.startX = e.clientX
      this.startY = e.clientY
      this.lockDirection = null
    },

    onPointerMove(e) {
      if (!this.swipe || !this.swiping) return

      this.currentX = e.clientX - this.startX
      this.currentY = e.clientY - this.startY

      if (!this.lockDirection && Math.max(Math.abs(this.currentX), Math.abs(this.currentY)) > 4) {
        this.lockDirection = Math.abs(this.currentX) > Math.abs(this.currentY) ? 'x' : 'y'

        if (this.lockDirection === 'x') {
          e.currentTarget.setPointerCapture?.(e.pointerId)
        }
      }

      if (this.lockDirection === 'x') {
        e.preventDefault()
      }
    },

    onPointerCancel() {
      this.resetSwipe()
    },

    onPointerUp(e) {
      if (!this.swipe) return

      this.swiping = false

      if (this.lockDirection !== 'x') {
        this.resetSwipe()
        return
      }

      const width = e.currentTarget.offsetWidth
      const threshold = width * 0.4

      if (Math.abs(this.currentX) > threshold) {
        manager.removeToast(this.id)
      } else {
        this.resetSwipe()
      }
    },

    resetSwipe() {
      this.swiping = false
      this.currentX = 0
      this.currentY = 0
      this.lockDirection = null
    }
  }
}

function normalizeActions(actions) {
  return (actions ?? []).map((action) => ({
    loading: false,
    ...action,
    href: safeUrl(action.href),
    run() {
      let result

      if (this.onClick) {
        result = this.onClick()
      } else if (this.method) {
        const component = window.Livewire?.find(this.component)

        if (!component) {
          console.warn(
            `[tallkit] Toast action "${this.label}" could not find Livewire component "${this.component}" to call "${this.method}".`,
            this
          )
          return
        }

        result = component.call(this.method, ...normalizeParams(this.params))
      } else if (this.event) {
        window.Livewire?.dispatch(this.event, this.params ?? {})
        return
      } else {
        console.warn(`[tallkit] Toast action "${this.label}" has no onClick, method, event, or href handler.`, this)
        return
      }

      if (result instanceof Promise) {
        this.loading = true
        result.finally(() => {
          this.loading = false
        })
      }
    }
  }))
}

function normalizeParams(params) {
  if (params == null) return []
  return Array.isArray(params) ? params : Object.values(params)
}

function resolveDuration(duration, title, message, hasActions = false) {
  if (duration === false) return null
  if (duration === true) return readingDuration(title, message)
  if (duration == null) return hasActions ? null : readingDuration(title, message)
  return toMilliseconds(duration, readingDuration(title, message))
}

function normalizePosition(position) {
  position ??= 'bottom-right'

  if (position === 'top') return 'top-right'
  if (position === 'bottom') return 'bottom-right'
  return position
}
