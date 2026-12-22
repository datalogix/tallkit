import { emit, prefersReducedMotion } from '../utils'

// The headings scroll inside the nearest ancestor that scrolls them, or the page.
function scrollerOf(el) {
  for (
    let node = el.parentElement;
    node && node !== document.body && node !== document.documentElement;
    node = node.parentElement
  ) {
    if (node.scrollHeight > node.clientHeight && /auto|scroll|overlay/.test(getComputedStyle(node).overflowY)) {
      return node
    }
  }

  return window
}

// The visible area of the scroller and the space a sticky header takes at its top (`scroll-padding-top`).
function viewOf(scroller) {
  if (scroller === window) {
    const html = document.documentElement

    return {
      top: 0,
      bottom: window.innerHeight,
      padding: parseFloat(getComputedStyle(html).scrollPaddingTop) || 0,
      scrolls: html.scrollHeight > window.innerHeight + 1,
      atStart: window.scrollY <= 0,
      atEnd: window.scrollY + window.innerHeight >= html.scrollHeight - 1
    }
  }

  const rect = scroller.getBoundingClientRect()
  const top = rect.top + scroller.clientTop

  return {
    top,
    bottom: top + scroller.clientHeight,
    padding: parseFloat(getComputedStyle(scroller).scrollPaddingTop) || 0,
    scrolls: true,
    atStart: scroller.scrollTop <= 0,
    atEnd: scroller.scrollTop + scroller.clientHeight >= scroller.scrollHeight - 1
  }
}

function marginOf(el) {
  return parseFloat(getComputedStyle(el).scrollMarginTop) || 0
}

// tk:toc: lists the headings of `levels` inside `target` (a selector) and marks the one being read, built again when
// the headings change.
export function toc({ target = 'main', levels = [2, 3] } = {}) {
  return {
    items: [],
    current: null,
    // Declared so Alpine keeps them on this component: an undeclared key is written to the outermost x-data.
    _observed: null,
    _headings: [],
    _key: '',
    _frame: null,
    _buildFrame: null,
    _locked: false,
    _lockTimeout: null,
    _observer: null,
    _onScroll: null,
    _onScrollEnd: null,
    _onNavigated: null,

    init() {
      this._onScroll = () => this.schedule()
      this._onScrollEnd = () => this.unlock()
      this._onNavigated = () => this.build()

      // Captured on the document, so the scroll of any box holding the headings is heard too.
      document.addEventListener('scroll', this._onScroll, { capture: true, passive: true })
      document.addEventListener('scrollend', this._onScrollEnd, { capture: true, passive: true })
      document.addEventListener('livewire:navigated', this._onNavigated)
      window.addEventListener('resize', this._onScroll, { passive: true })

      this.build()
    },

    destroy() {
      document.removeEventListener('scroll', this._onScroll, { capture: true })
      document.removeEventListener('scrollend', this._onScrollEnd, { capture: true })
      document.removeEventListener('livewire:navigated', this._onNavigated)
      window.removeEventListener('resize', this._onScroll)
      this._observer?.disconnect()
      cancelAnimationFrame(this._frame)
      cancelAnimationFrame(this._buildFrame)
      clearTimeout(this._lockTimeout)
    },

    build() {
      const root = (target && document.querySelector(target)) || document
      const observed = root === document ? document.body : root

      // wire:navigate puts a new body (and a new target) in the page.
      if (observed !== this._observed) {
        this._observed = observed
        this.observe(observed)
      }

      const selector = levels.map((level) => `h${level}[id]`).join(', ')

      // data-toc-skip on a heading, or on an element around it inside the area read (a preview of
      // an example, in docs): a toc reading inside that element still lists its headings.
      const skipped = (el) => {
        const skip = el.closest('[data-toc-skip]')

        return skip !== null && skip !== root && root.contains(skip)
      }

      this._headings = Array.from(root.querySelectorAll(selector)).filter(
        (el) => el.id !== '' && !skipped(el) && !this.$root.contains(el)
      )

      const items = this._headings.map((el) => {
        const level = Number(el.tagName.slice(1))
        // The text without the heading's link to itself (tk:heading anchor, a markdown permalink).
        const copy = el.cloneNode(true)
        copy.querySelector(`a[href="#${CSS.escape(el.id)}"]`)?.remove()

        return {
          id: el.id,
          label: (el.dataset.tocLabel?.trim() || copy.textContent).replace(/\s+/g, ' ').trim(),
          level,
          depth: levels.indexOf(level)
        }
      })

      // Only a real change re-renders the links.
      const key = JSON.stringify(items)

      if (key !== this._key) {
        this._key = key
        this.items = items
      }

      this.spy()
    },

    // Livewire updates, Alpine templates and scripts that change the target rebuild the list.
    observe(el) {
      this._observer?.disconnect()

      this._observer = new MutationObserver((records) => {
        if (records.every((record) => this.$root.contains(record.target))) return

        cancelAnimationFrame(this._buildFrame)
        this._buildFrame = requestAnimationFrame(() => this.build())
      })

      this._observer.observe(el, {
        subtree: true,
        childList: true,
        characterData: true,
        attributeFilter: ['id', 'data-toc-label', 'data-toc-skip']
      })
    },

    schedule() {
      if (this._frame) return

      this._frame = requestAnimationFrame(() => {
        this._frame = null
        this.spy()
      })
    },

    // The current heading is the last one that reached the top of the scroller, below its
    // `scroll-padding-top` and the heading's own `scroll-margin-top` (the room left for a sticky
    // header, the same the browser leaves when it scrolls to the heading).
    spy() {
      if (this._locked) return

      const headings = this._headings.filter((el) => el.isConnected && el.getClientRects().length)

      if (!headings.length) {
        this.select(null)
        return
      }

      const view = viewOf(scrollerOf(headings[0]))
      let current = headings[0]

      for (const el of headings) {
        if (el.getBoundingClientRect().top - view.top > view.padding + marginOf(el) + 1) break

        current = el
      }

      // At the end of the scroll the last sections may be too short to reach the top: the last
      // heading in view is then the current one.
      if (view.scrolls && !view.atStart && view.atEnd) {
        const visible = headings.filter((el) => {
          const top = el.getBoundingClientRect().top

          return top >= view.top && top < view.bottom
        })

        if (visible.length) current = visible.at(-1)
      }

      this.select(current.id)
    },

    select(id) {
      if (this.current === id) return

      this.current = id
      // Later: the first one fires from init(), before Alpine binds the x-on:changed of the same tag.
      emit(this.$root, 'changed', { id }, { later: true })
    },

    go(event, id) {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return

      const heading = this._headings.find((el) => el.id === id)

      if (!heading?.isConnected) return

      event.preventDefault()

      // The clicked link stays current while the scroll runs, even if its heading cannot reach the top.
      this.lock()
      this.select(id)

      const behavior = prefersReducedMotion() ? 'auto' : 'smooth'
      const scroller = scrollerOf(heading)

      // Only the box holding the headings scrolls, not the page around it.
      if (scroller === window) {
        heading.scrollIntoView({ behavior, block: 'start' })
      } else {
        const view = viewOf(scroller)

        scroller.scrollTo({
          top: scroller.scrollTop + heading.getBoundingClientRect().top - view.top - view.padding - marginOf(heading),
          behavior
        })
      }

      // Replaced, not pushed: a new history entry would make Livewire restore the page on Back.
      history.replaceState(history.state, '', `#${encodeURIComponent(id)}`)

      // Keyboard and screen reader users continue from the heading, as after a native anchor jump.
      if (!heading.hasAttribute('tabindex')) heading.setAttribute('tabindex', '-1')
      heading.focus({ preventScroll: true })
    },

    lock() {
      this._locked = true
      clearTimeout(this._lockTimeout)
      this._lockTimeout = setTimeout(() => this.unlock(), 1000)
    },

    unlock() {
      if (!this._locked) return

      this._locked = false
      clearTimeout(this._lockTimeout)
    }
  }
}
