import { describe, expect, it, vi } from 'vitest'
import { choice } from '../../../resources/js/utils/choice'

describe('choice', () => {
  it('picks the singular or the plural form by the plural rules of the locale', () => {
    const text = ':count row selected|:count rows selected'

    expect(choice(text, 1, {}, 'en')).toBe('1 row selected')
    expect(choice(text, 2, {}, 'en')).toBe('2 rows selected')
    expect(choice(text, 0, {}, 'en')).toBe('0 rows selected')
    expect(choice(text, 1000000, {}, 'pt_BR')).toBe('1000000 rows selected')
  })

  it('reads the forms of a language with more than two', () => {
    const text = ':count файл|:count файла|:count файлов'

    expect(choice(text, 1, {}, 'ru')).toBe('1 файл')
    expect(choice(text, 3, {}, 'ru')).toBe('3 файла')
    expect(choice(text, 5, {}, 'ru')).toBe('5 файлов')
  })

  it('takes an exact count or a range first', () => {
    const text = '{0} No rows|{1} One row|[2,5] A few rows|[6,*] :count rows'

    expect(choice(text, 0, {}, 'en')).toBe('No rows')
    expect(choice(text, 1, {}, 'en')).toBe('One row')
    expect(choice(text, 4, {}, 'en')).toBe('A few rows')
    expect(choice(text, 40, {}, 'en')).toBe('40 rows')
    expect(choice('[*,0] None|{1} One|Many', -2, {}, 'en')).toBe('None')
  })

  it('replaces the other placeholders, and keeps a text with one form', () => {
    expect(choice(':count file of :name|:count files of :name', 2, { name: 'Ana' }, 'en')).toBe('2 files of Ana')
    expect(choice(':count item', 3, {}, 'en')).toBe('3 item')
    expect(choice(':count item|:count items', 3, { count: '3,0' }, 'en')).toBe('3,0 items')
    expect(choice(null, 1)).toBe('')
  })

  it('builds the plural rules of a locale once', () => {
    const spy = vi.spyOn(Intl, 'PluralRules')

    try {
      expect(choice('a|b', 2, {}, 'fr')).toBe('b')
      expect(choice('a|b', 1, {}, 'fr')).toBe('a')
      expect(choice('a|b', 1, {}, 'de')).toBe('a')
      expect(spy).toHaveBeenCalledTimes(2)
    } finally {
      spy.mockRestore()
    }
  })
})
