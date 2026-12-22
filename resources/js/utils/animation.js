import { toMilliseconds } from './timer'

// Internal: whether the user asked for reduced motion; false where matchMedia is missing.
export function prefersReducedMotion() {
  return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
}

// Internal: the longest transition duration plus delay of an element, in milliseconds; 0 when it has none.
export function getTransitionTimeout(element) {
  const style = window.getComputedStyle(element)
  const durations = style.transitionDuration.split(',')
  const delays = style.transitionDelay.split(',')

  return durations.reduce((max, duration, index) => {
    const delay = delays[index] ?? delays[delays.length - 1] ?? '0s'
    return Math.max(max, toMilliseconds(duration) + toMilliseconds(delay))
  }, 0)
}

// Calls callback when the transition el starts this frame ends (its own, not a child's), or after its duration if
// no transitionend comes; on the next frame when it has none. Returns a function that cancels it.
export function afterTransition(el, callback) {
  let frameId = null
  let fallbackId = null
  let done = false

  const onTransitionEnd = (event) => {
    if (event.target === el) finish()
  }

  const cleanup = () => {
    if (frameId !== null) cancelAnimationFrame(frameId)
    clearTimeout(fallbackId)
    el.removeEventListener('transitionend', onTransitionEnd)
  }

  const finish = () => {
    if (done) return
    done = true
    cleanup()
    callback()
  }

  frameId = requestAnimationFrame(() => {
    frameId = null

    const timeout = getTransitionTimeout(el)

    if (timeout === 0) return finish()

    el.addEventListener('transitionend', onTransitionEnd)
    fallbackId = setTimeout(finish, timeout + 50)
  })

  return () => {
    done = true
    cleanup()
  }
}

function runTransition(el, options = {}) {
  let frameId = null
  let fallbackId = null
  let onTransitionEnd = null
  let finished = false

  const cleanup = () => {
    if (frameId !== null) {
      cancelAnimationFrame(frameId)
      frameId = null
    }

    if (fallbackId !== null) {
      clearTimeout(fallbackId)
      fallbackId = null
    }

    if (onTransitionEnd) {
      el.removeEventListener('transitionend', onTransitionEnd)
      onTransitionEnd = null
    }
  }

  const finish = () => {
    if (finished) return
    finished = true

    cleanup()

    options.onDone?.()
  }

  const applyClasses = (remove = [], add = []) => {
    if (remove.length) el.classList.remove(...remove)
    if (add.length) el.classList.add(...add)
  }

  const timeout = getTransitionTimeout(el)

  if (prefersReducedMotion() || timeout === 0) {
    applyClasses(options.from, options.to)
    options.start?.()
    options.finish?.()
    finish()
    return () => {}
  }

  applyClasses(options.to, options.from)
  options.start?.()

  frameId = requestAnimationFrame(() => {
    frameId = null
    void el.offsetHeight

    applyClasses(options.from, options.to)
    options.finish?.()
  })

  onTransitionEnd = (event) => {
    if (event.target !== el) return

    finish()
  }

  el.addEventListener('transitionend', onTransitionEnd)

  fallbackId = window.setTimeout(finish, timeout + Math.max(timeout * 0.1, 50))

  return cleanup
}

// Internal: fades el out through the opacity-100/opacity-0 classes; at once with reduced motion or no transition.
// options.onDone runs at the end. Returns a function that cancels it.
export function fadeOut(el, options = {}) {
  return runTransition(el, {
    from: ['opacity-100'],
    to: ['opacity-0'],
    ...options
  })
}

// Internal: animates el's height, margins and padding to 0 from its current size, then removes the inline styles
// it set and runs options.onDone; at once with reduced motion or no transition. Returns a cancel function.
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
