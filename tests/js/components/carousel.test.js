// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from 'vitest'
import { carousel } from '../../../resources/js/components/carousel'
import { globalKey } from '../../../resources/js/utils'
import { fakeAlpine, html, mount } from '../alpine'

// Alpine's reactive() hands back a new proxy for an object read from it, never the object stored.
function proxyingReactive(target) {
  return new Proxy(target, {
    get: (object, key) => (object[key] && typeof object[key] === 'object' ? new Proxy(object[key], {}) : object[key])
  })
}

afterEach(() => {
  delete window[globalKey('Carousels')]
  delete window.Alpine
  document.body.innerHTML = ''
})

function setup() {
  fakeAlpine()
  window.Alpine.reactive = proxyingReactive
  window.IntersectionObserver ??= class {
    observe() {}
    disconnect() {}
  }
}

function mountCarousel(name) {
  const root = html('<div><div data-tallkit-carousel-viewport><div data-tallkit-carousel-track></div></div></div>')

  return mount(Object.assign(carousel({ name }), { $watch() {} }), root)
}

describe('carousel', () => {
  it('leaves the registry when destroyed, so navigating away keeps no detached carousel', () => {
    setup()

    for (let visit = 0; visit < 3; visit++) {
      mountCarousel(`carousel-${visit}`).destroy()
    }

    expect(Object.keys(window[globalKey('Carousels')])).toEqual([])
  })

  it('keeps the entry of a newer carousel with the same name', () => {
    setup()

    const old = mountCarousel('gallery')
    const current = mountCarousel('gallery')

    old.destroy()

    expect(window[globalKey('Carousels')].gallery._root).toBe(current._root)
  })
})
