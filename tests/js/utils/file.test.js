import { afterEach, describe, expect, it, vi } from 'vitest'
import { fileType, formatFileSize, formatUploadSize, readTextPrefix } from '../../../resources/js/utils/file'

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

describe('formatUploadSize', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('floors a limit in kilobytes as the server hint does, in the page language', () => {
    vi.stubGlobal('document', { documentElement: { lang: 'pt-BR' } })

    expect(formatUploadSize(1536)).toBe('1,5 MB')
    expect(formatUploadSize(2047)).toBe('1,9 MB')
    expect(formatUploadSize(2048)).toBe('2 MB')
    expect(formatUploadSize(1000)).toBe('1.000 KB')
    expect(formatUploadSize(10000)).toBe('9,7 MB')
    expect(formatUploadSize(20479)).toBe('19 MB')
    expect(formatUploadSize(1)).toBe('1 KB')

    vi.stubGlobal('document', { documentElement: { lang: 'en-US' } })

    expect(formatUploadSize(1536)).toBe('1.5 MB')
  })
})

describe('readTextPrefix', () => {
  const streamed = (...chunks) =>
    new Response(
      new ReadableStream({
        start(controller) {
          chunks.forEach((chunk) => controller.enqueue(new TextEncoder().encode(chunk)))
          controller.close()
        }
      })
    )

  it('reads the whole text under the limit', async () => {
    expect(await readTextPrefix(streamed('<b>hi</b>', ' there'), 100)).toEqual({
      text: '<b>hi</b> there',
      truncated: false
    })
  })

  it('stops at the limit and drops a character cut in half', async () => {
    expect(await readTextPrefix(streamed('abc', 'defgh'), 5)).toEqual({ text: 'abcde', truncated: true })
    // "é" is two bytes in UTF-8: a limit of 2 bytes cuts it, so only "a" is shown.
    expect(await readTextPrefix(streamed('aé'), 2)).toEqual({ text: 'a', truncated: true })
  })

  it('reads a response without a stream', async () => {
    expect(await readTextPrefix({ body: null, text: async () => 'abcdef' }, 4)).toEqual({
      text: 'abcd',
      truncated: true
    })
  })
})
