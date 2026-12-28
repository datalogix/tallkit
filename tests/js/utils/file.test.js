import { afterEach, describe, expect, it, vi } from 'vitest'
import { fileType, formatFileSize } from '../../../resources/js/utils/file'

describe('formatFileSize', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('formats in the unit that fits, in the page language', () => {
    vi.stubGlobal('document', { documentElement: { lang: 'en-US' } })

    expect(formatFileSize(0)).toBe('0 B')
    expect(formatFileSize(512)).toBe('512 B')
    expect(formatFileSize(1536)).toBe('1.5 KB')
    expect(formatFileSize(5 * 1024 ** 2, 2)).toBe('5 MB')

    vi.stubGlobal('document', { documentElement: { lang: 'pt-BR' } })

    expect(formatFileSize(1536)).toBe('1,5 KB')
  })

  it('moves up a unit when rounding reaches 1024', () => {
    vi.stubGlobal('document', { documentElement: { lang: 'en-US' } })

    expect(formatFileSize(1023.96 * 1024)).toBe('1 MB')
  })
})

describe('fileType', () => {
  it('reads the media type first', () => {
    expect(fileType('photo.pdf', 'image/png', { document: ['pdf'] })).toBe('image')
    expect(fileType('clip', 'video/mp4')).toBe('video')
    expect(fileType('song', 'audio/mpeg')).toBe('audio')
  })

  it('falls back to the extension of the name', () => {
    expect(fileType('Report.PDF', '', { document: ['pdf', 'docx'] })).toBe('document')
    expect(fileType('archive.zip', null, { document: ['pdf'] })).toBe('unknown')
    expect(fileType('README', null, { document: ['pdf'] })).toBe('unknown')
  })
})
