// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { copyText } from '../../../resources/js/utils/clipboard'

describe('copyText', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    document.body.innerHTML = ''
  })

  it('uses the clipboard API when there is one', async () => {
    const writeText = vi.fn(() => Promise.resolve())
    vi.stubGlobal('navigator', { clipboard: { writeText } })

    expect(await copyText(42)).toBe(true)
    expect(writeText).toHaveBeenCalledWith('42')
  })

  it('falls back to a hidden textarea without the clipboard API', async () => {
    vi.stubGlobal('navigator', {})
    let copied = null
    document.execCommand = vi.fn(() => {
      copied = document.activeElement?.value
      return true
    })

    const button = document.createElement('button')
    document.body.append(button)
    button.focus()

    expect(await copyText('composer require datalogix/tallkit', button)).toBe(true)
    expect(copied).toBe('composer require datalogix/tallkit')
    expect(document.querySelector('textarea')).toBeNull()
    expect(document.activeElement).toBe(button)
  })

  it('resolves to false when nothing can copy', async () => {
    vi.stubGlobal('navigator', {})
    document.execCommand = vi.fn(() => {
      throw new Error('blocked')
    })

    expect(await copyText('x')).toBe(false)
  })
})
