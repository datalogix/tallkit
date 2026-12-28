import { afterEach, describe, expect, it, vi } from 'vitest'
import { csrfHeaders, uploadEditorFile } from '../../../resources/js/utils/upload'

function stubPage({ cookie = '', meta = null } = {}) {
  vi.stubGlobal('window', { location: { href: 'https://app.test/posts', origin: 'https://app.test' } })
  vi.stubGlobal('document', {
    cookie,
    querySelector: (selector) => (selector === 'meta[name="csrf-token"]' && meta ? { content: meta } : null)
  })
}

describe('csrfHeaders', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('sends the XSRF cookie to the same origin', () => {
    stubPage({ cookie: 'theme=dark; XSRF-TOKEN=abc%3D', meta: 'meta-token' })

    expect(csrfHeaders('/upload')).toEqual({ 'X-XSRF-TOKEN': 'abc=' })
    expect(csrfHeaders('https://app.test/upload')).toEqual({ 'X-XSRF-TOKEN': 'abc=' })
  })

  it('falls back to the csrf-token meta tag', () => {
    stubPage({ meta: 'meta-token' })

    expect(csrfHeaders('/upload')).toEqual({ 'X-CSRF-TOKEN': 'meta-token' })
  })

  it('sends nothing without a token', () => {
    stubPage()

    expect(csrfHeaders('/upload')).toEqual({})
  })

  it('sends nothing to another origin', () => {
    stubPage({ cookie: 'XSRF-TOKEN=abc', meta: 'meta-token' })

    expect(csrfHeaders('https://cdn.example.com/upload')).toEqual({})
    expect(csrfHeaders('//cdn.example.com/upload')).toEqual({})
  })
})

describe('uploadEditorFile', () => {
  const file = { name: 'a.png', size: 4096 }
  const upload = { url: '/upload', maxSize: { image: 1 } }

  it('fills the replacements of the messages', async () => {
    await expect(uploadEditorFile(file, 'image', upload, { tooLarge: 'Max :size' })).rejects.toThrow(/^Max 1(\.0)? KB$/)
    await expect(uploadEditorFile(file, 'image', upload)).rejects.toThrow(/^The file may not be larger than 1/)
    await expect(uploadEditorFile(file, 'video', upload)).rejects.toThrow('This file type is not allowed.')
  })
})
