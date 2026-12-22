// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { escapeHtml, format, parseCommaList, safeUrl, slug } from '../../../resources/js/utils/string'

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

describe('format', () => {
  it('fills the placeholders in one pass', () => {
    expect(format('Slide :n of :total', { n: 2, total: 5 })).toBe('Slide 2 of 5')
    expect(format(':name and :name', { name: ':total' })).toBe(':total and :total')
  })

  it('inserts the values as written', () => {
    expect(format('Remove :name', { name: 'a$&b.pdf' })).toBe('Remove a$&b.pdf')
  })

  it('keeps unknown or empty placeholders and empty texts', () => {
    expect(format('Go to :page', {})).toBe('Go to :page')
    expect(format('Go to :page', { page: null })).toBe('Go to :page')
    expect(format('Go to :page')).toBe('Go to :page')
    expect(format(null, { page: 1 })).toBe(null)
  })
})
