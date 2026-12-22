import { afterEach, describe, expect, it, vi } from 'vitest'
import { detectFileType, formatFileSize } from '../../../resources/js/utils/file'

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

describe('detectFileType', () => {
  it('reads the media type first', () => {
    expect(detectFileType('image/png', 'photo.pdf', { document: ['pdf'] })).toBe('image')
    expect(detectFileType('video/mp4', 'clip')).toBe('video')
    expect(detectFileType('audio/mpeg', 'song')).toBe('audio')
  })

  it('falls back to the extension of the name', () => {
    expect(detectFileType('', 'Report.PDF', { document: ['pdf', 'docx'] })).toBe('document')
    expect(detectFileType(null, 'archive.zip', { document: ['pdf'] })).toBe('unknown')
    expect(detectFileType(null, 'README', { document: ['pdf'] })).toBe('unknown')
  })
})
