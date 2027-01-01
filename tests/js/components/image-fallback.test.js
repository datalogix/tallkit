// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import { imageFallback } from '../../../resources/js/components/image-fallback'
import { html, mount } from '../alpine'

function setup(options, attributes = '') {
  const el = html(`<span><img src="/a.jpg" srcset="/a.jpg 1x, /b.jpg 2x" sizes="50vw" ${attributes}></span>`)
  const image = el.querySelector('img')
  const data = imageFallback(options)

  data.$refs = { image }

  return { image, data: mount(data, el) }
}

describe('imageFallback', () => {
  it('shows the placeholder when the image fails, and the image again when it loads', () => {
    const { image, data } = setup()

    image.dispatchEvent(new Event('error'))
    expect(data.failed).toBe(true)

    image.dispatchEvent(new Event('load'))
    expect(data.failed).toBe(false)
  })

  it('tries the fallback image once, without the srcset, before the placeholder', () => {
    const { image, data } = setup({ fallback: '/fallback.jpg' })

    image.dispatchEvent(new Event('error'))
    expect(data.failed).toBe(false)
    expect(image.getAttribute('src')).toBe('/fallback.jpg')
    expect(image.hasAttribute('srcset')).toBe(false)
    expect(image.hasAttribute('sizes')).toBe(false)

    image.dispatchEvent(new Event('error'))
    expect(data.failed).toBe(true)
  })

  it('keeps the fallback through a Livewire update that sends the broken source again', () => {
    const hooks = {}
    window.Livewire = { hook: (name, callback) => ((hooks[name] = callback), () => delete hooks[name]) }

    try {
      const { image, data } = setup({ fallback: '/fallback.jpg' })

      image.dispatchEvent(new Event('error'))

      const same = document.createElement('img')
      same.setAttribute('src', '/a.jpg')
      same.setAttribute('srcset', '/a.jpg 1x')
      hooks['morph.updating']({ el: image, toEl: same })
      expect(same.getAttribute('src')).toBe('/fallback.jpg')
      expect(same.hasAttribute('srcset')).toBe(false)

      const changed = document.createElement('img')
      changed.setAttribute('src', '/new.jpg')
      hooks['morph.updating']({ el: image, toEl: changed })
      expect(changed.getAttribute('src')).toBe('/new.jpg')

      data.destroy()
      const after = document.createElement('img')
      after.setAttribute('src', '/a.jpg')
      hooks['morph.updating']({ el: image, toEl: after })
      expect(after.getAttribute('src')).toBe('/a.jpg')
    } finally {
      delete window.Livewire
    }
  })

  it('catches an image that failed before Alpine ran', async () => {
    const decode = vi.spyOn(HTMLImageElement.prototype, 'decode').mockRejectedValue(new Error('broken'))
    const complete = Object.getOwnPropertyDescriptor(HTMLImageElement.prototype, 'complete')
    Object.defineProperty(HTMLImageElement.prototype, 'complete', { configurable: true, get: () => true })

    const { data } = setup()

    await vi.waitFor(() => expect(data.failed).toBe(true))

    decode.mockRestore()
    if (complete) Object.defineProperty(HTMLImageElement.prototype, 'complete', complete)
    else delete HTMLImageElement.prototype.complete
  })
})
