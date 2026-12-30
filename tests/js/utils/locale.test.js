import { afterEach, describe, expect, it, vi } from 'vitest'
import { resolveLocale } from '../../../resources/js/utils/locale'

describe('resolveLocale', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('canonicalizes the given locale', () => {
    expect(resolveLocale('pt_br')).toBe('pt-BR')
    expect(resolveLocale('EN-us')).toBe('en-US')
  })

  it('falls back to the page language, then the browser language', () => {
    vi.stubGlobal('document', { documentElement: { lang: 'pt_BR' } })
    vi.stubGlobal('navigator', { language: 'es-ES' })

    expect(resolveLocale()).toBe('pt-BR')
    expect(resolveLocale('not a locale!')).toBe('pt-BR')

    vi.stubGlobal('document', { documentElement: { lang: '' } })

    expect(resolveLocale()).toBe('es-ES')
  })

  it('ends with en-US', () => {
    vi.stubGlobal('document', undefined)
    vi.stubGlobal('navigator', undefined)

    expect(resolveLocale()).toBe('en-US')
  })
})

describe('resolveLocale with the script tag', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    vi.resetModules()
  })

  it('prefers the locale of the script tag to the page language, and skips locales Intl has no data for', async () => {
    vi.resetModules()
    vi.stubGlobal('document', {
      documentElement: { lang: 'en' },
      querySelector: (selector) => (selector === 'script[data-tallkit-locale]' ? { getAttribute: () => 'pt-BR' } : null)
    })

    const { resolveLocale: resolve } = await import('../../../resources/js/utils/locale')

    expect(resolve()).toBe('pt-BR')
    expect(resolve('en-gb')).toBe('en-GB')
    expect(resolve('jp')).toBe('pt-BR')
    expect(resolve('xx')).toBe('pt-BR')
  })
})
