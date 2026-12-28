import { toMilliseconds } from './timer'

export function prefersReducedMotion() {
  return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
}

export function transitionDuration(element) {
  const style = window.getComputedStyle(element)
  const durations = style.transitionDuration.split(',')
  const delays = style.transitionDelay.split(',')

  return durations.reduce((max, duration, index) => {
    const delay = delays[index] ?? delays[delays.length - 1] ?? '0s'
    return Math.max(max, toMilliseconds(duration) + toMilliseconds(delay))
  }, 0)
}

// transitionend never fires when the transition is cut short (display: none, a removed node): the timeout covers it.
function waitTransitionEnd(el, timeout, margin, callback) {
  let fallbackId = null

  const onTransitionEnd = (event) => {
    if (event.target === el) finish()
  }

  const stop = () => {
    clearTimeout(fallbackId)
    el.removeEventListener('transitionend', onTransitionEnd)
  }

  const finish = () => {
    stop()
    callback()
  }

  el.addEventListener('transitionend', onTransitionEnd)
  fallbackId = setTimeout(finish, timeout + margin)

  return stop
}

export function afterTransition(el, callback) {
  let stopWaiting = null

  let frameId = requestAnimationFrame(() => {
    frameId = null

    const timeout = transitionDuration(el)

    if (timeout === 0) return callback()

    stopWaiting = waitTransitionEnd(el, timeout, 50, callback)
  })

  return () => {
    if (frameId !== null) cancelAnimationFrame(frameId)
    stopWaiting?.()
  }
}

function runTransition(el, options = {}) {
  const applyClasses = (remove = [], add = []) => {
    if (remove.length) el.classList.remove(...remove)
    if (add.length) el.classList.add(...add)
  }

  const timeout = transitionDuration(el)

  if (prefersReducedMotion() || timeout === 0) {
    applyClasses(options.from, options.to)
    options.start?.()
    options.finish?.()
    options.onDone?.()
    return () => {}
  }

  applyClasses(options.to, options.from)
  options.start?.()

  let frameId = requestAnimationFrame(() => {
    frameId = null
    void el.offsetHeight

    applyClasses(options.from, options.to)
    options.finish?.()
  })

  const cancelFrame = () => {
    if (frameId !== null) cancelAnimationFrame(frameId)
    frameId = null
  }

  const stopWaiting = waitTransitionEnd(el, timeout, Math.max(timeout * 0.1, 50), () => {
    cancelFrame()
    options.onDone?.()
  })

  return () => {
    cancelFrame()
    stopWaiting()
  }
}

export function fadeOut(el, options = {}) {
  return runTransition(el, {
    from: ['opacity-100'],
    to: ['opacity-0'],
    ...options
  })
}

export function collapse(el, options = {}) {
  const style = window.getComputedStyle(el)

  const height = el.offsetHeight

  const marginTop = style.marginTop
  const marginBottom = style.marginBottom
  const paddingTop = style.paddingTop
  const paddingBottom = style.paddingBottom

  el.style.height = `${height}px`
  el.style.overflow = 'hidden'
  el.style.marginTop = marginTop
  el.style.marginBottom = marginBottom
  el.style.paddingTop = paddingTop
  el.style.paddingBottom = paddingBottom
  el.style.opacity = '1'

  void el.offsetHeight

  return runTransition(el, {
    ...options,

    start() {
      el.style.willChange = 'height, margin, padding, opacity'

      options.start?.()
    },

    finish() {
      el.style.height = '0px'
      el.style.marginTop = '0px'
      el.style.marginBottom = '0px'
      el.style.paddingTop = '0px'
      el.style.paddingBottom = '0px'
      el.style.opacity = '0'

      options.finish?.()
    },

    onDone() {
      el.style.removeProperty('height')
      el.style.removeProperty('overflow')
      el.style.removeProperty('margin-top')
      el.style.removeProperty('margin-bottom')
      el.style.removeProperty('padding-top')
      el.style.removeProperty('padding-bottom')
      el.style.removeProperty('opacity')
      el.style.removeProperty('will-change')

      options.onDone?.()
    }
  })
}
