// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { escapeHtml, parseCommaList, safeUrl, slug } from '../../../resources/js/utils/string'

describe('parseCommaList', () => {
  it('splits, trims and drops empty items', () => {
    expect(parseCommaList(' a, b ,,c ')).toEqual(['a', 'b', 'c'])
  })

  it('keeps arrays and handles empty values', () => {
    expect(parseCommaList(['a', '', 'b'])).toEqual(['a', 'b'])
    expect(parseCommaList(null)).toEqual([])
    expect(parseCommaList('')).toEqual([])
  })
})

describe('escapeHtml', () => {
  it('escapes the HTML special characters', () => {
    expect(escapeHtml(`<a href="x">'&'</a>`)).toBe('&lt;a href=&quot;x&quot;&gt;&#39;&amp;&#39;&lt;/a&gt;')
  })

  it('passes null and undefined through', () => {
    expect(escapeHtml(null)).toBeNull()
    expect(escapeHtml(undefined)).toBeUndefined()
  })
})

describe('slug', () => {
  it('removes accents and symbols and joins words with dashes', () => {
    expect(slug('  Ação Rápida! 2 ')).toBe('acao-rapida-2')
  })

  it('returns empty values as they are', () => {
    expect(slug('')).toBe('')
    expect(slug(null)).toBeNull()
  })
})

describe('safeUrl', () => {
  it('keeps http and https URLs, absolute or relative', () => {
    expect(safeUrl('https://example.com/a')).toBe('https://example.com/a')
    expect(safeUrl('/path?a=1')).toBe('/path?a=1')
  })

  it('rejects other protocols and empty values', () => {
    expect(safeUrl('javascript:alert(1)')).toBeNull()
    expect(safeUrl('data:text/html,x')).toBeNull()
    expect(safeUrl('  ')).toBeNull()
    expect(safeUrl(null)).toBeNull()
    expect(safeUrl(undefined)).toBeNull()
  })

  it('rejects URLs that do not parse', () => {
    expect(safeUrl('http://[')).toBeNull()
  })
})
