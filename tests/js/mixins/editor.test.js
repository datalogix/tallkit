// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import {
  EDITOR_GROUP_ORDER,
  parseToolbar,
  reportUploadFailed,
  uploadEditorFile
} from '../../../resources/js/mixins/editor'

describe('parseToolbar', () => {
  it('returns null without a toolbar', () => {
    expect(parseToolbar('', EDITOR_GROUP_ORDER)).toBeNull()
    expect(parseToolbar(null, EDITOR_GROUP_ORDER)).toBeNull()
  })

  it('returns no groups for none', () => {
    expect(parseToolbar('text none', EDITOR_GROUP_ORDER)).toEqual([])
  })

  it('returns every group for full', () => {
    expect(parseToolbar('full', EDITOR_GROUP_ORDER)).toBe(EDITOR_GROUP_ORDER)
  })

  it('keeps the order of the groups, not of the tokens', () => {
    expect(parseToolbar('  link   text heading ', EDITOR_GROUP_ORDER)).toEqual(['text', 'heading', 'link'])
  })

  it('warns about unknown groups and drops them', () => {
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => {})

    expect(parseToolbar('text emoji', EDITOR_GROUP_ORDER)).toEqual(['text'])
    expect(warn).toHaveBeenCalledWith('[tallkit] Unknown editor toolbar group "emoji"')

    warn.mockRestore()
  })
})

describe('uploadEditorFile', () => {
  const file = { name: 'a.png', size: 4096 }
  const upload = { url: '/upload', maxSize: { image: 1 } }

  it('fills the replacements of the messages', async () => {
    await expect(
      uploadEditorFile(file, { type: 'image', upload, messages: { tooLarge: 'Max :size' } })
    ).rejects.toThrow(/^Max 1(\.0)? KB$/)
    await expect(uploadEditorFile(file, { type: 'image', upload })).rejects.toThrow(
      /^The file may not be larger than 1/
    )
    await expect(uploadEditorFile(file, { type: 'video', upload })).rejects.toThrow('This file type is not allowed.')
  })
})

describe('reportUploadFailed', () => {
  it('emits upload-failed and skips the notice when it is prevented or notify is off', () => {
    vi.spyOn(console, 'error').mockImplementation(() => {})
    const el = new EventTarget()
    const seen = []
    el.addEventListener('upload-failed', (event) => {
      seen.push(event.detail)
      event.preventDefault()
    })
    vi.stubGlobal('window', { alert: vi.fn() })

    expect(reportUploadFailed(el, new Error('Too big'), { file: 'f', type: 'image' })).toBe('Too big')
    expect(reportUploadFailed(el, null, { notify: false })).toBe('The file could not be uploaded.')
    expect(seen[0]).toMatchObject({ file: 'f', type: 'image', message: 'Too big' })
    expect(window.alert).not.toHaveBeenCalled()

    vi.unstubAllGlobals()
    vi.restoreAllMocks()
  })
})

describe('uploadEditorFile server answers', () => {
  const file = new File(['x'], 'a.png', { type: 'image/png' })
  const upload = { url: '/upload', maxSize: { image: 1 } }
  const messages = { expired: 'Page expired', tooManyUploads: 'Slow down', failed: 'Failed' }
  const answer = (status, body) =>
    vi.stubGlobal('fetch', () => Promise.resolve({ ok: false, status, json: () => Promise.resolve(body) }))

  it('shows its own message for an expired page and too many uploads, not the raw server one', async () => {
    answer(419, { message: 'CSRF token mismatch.' })
    await expect(uploadEditorFile(file, { type: 'image', upload, messages })).rejects.toThrow('Page expired')

    answer(429, { message: 'Too Many Attempts.' })
    await expect(uploadEditorFile(file, { type: 'image', upload, messages })).rejects.toThrow('Slow down')

    answer(403, { message: 'The upload link is invalid or has expired.' })
    await expect(uploadEditorFile(file, { type: 'image', upload, messages })).rejects.toThrow(
      'The upload link is invalid or has expired.'
    )

    vi.unstubAllGlobals()
  })
})
