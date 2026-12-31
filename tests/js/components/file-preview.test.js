// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { filePreview } from '../../../resources/js/components/file-preview'
import { mount } from '../alpine'

let observed

beforeEach(() => {
  observed = null
  vi.stubGlobal(
    'IntersectionObserver',
    class {
      constructor(callback) {
        this.callback = callback
      }

      observe() {
        observed = this
      }

      disconnect() {
        this.disconnected = true
      }
    }
  )
})

afterEach(() => vi.unstubAllGlobals())

const appear = () => observed.callback([{ isIntersecting: true }])

describe('filePreview', () => {
  it('fetches a text file only when it comes near the view', async () => {
    const fetch = vi.fn(async () => new Response('<script>x</script>'))
    vi.stubGlobal('fetch', fetch)

    const data = mount(filePreview({ url: '/a.txt', text: true, maxBytes: 100 }), document.createElement('div'))

    expect(fetch).not.toHaveBeenCalled()

    await appear()
    await vi.waitFor(() => expect(data.text).toBe('<script>x</script>'))
    expect(data.truncated).toBe(false)
    expect(observed.disconnected).toBe(true)
  })

  it('fails over to the empty state when the request fails', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => new Response('nope', { status: 404 }))
    )

    const data = mount(filePreview({ url: '/a.txt', text: true }), document.createElement('div'))

    await appear()
    await vi.waitFor(() => expect(data.failed).toBe(true))
    expect(data.text).toBe(null)
  })

  it('does not fetch video or audio, and aborts on destroy', async () => {
    const fetch = vi.fn(() => new Promise(() => {}))
    vi.stubGlobal('fetch', fetch)

    mount(filePreview({ url: '/a.mp4' }), document.createElement('div'))
    expect(observed).toBe(null)

    const data = mount(filePreview({ url: '/a.txt', text: true }), document.createElement('div'))

    appear()
    data.destroy()

    expect(fetch.mock.calls[0][1].signal.aborted).toBe(true)
    expect(data.failed).toBe(false)
  })
})
