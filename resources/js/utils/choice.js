import { resolveLocale } from './locale'
import { format } from './string'

// Laravel's MessageSelector: an exact count ({0}) or a range ([2,*]) first, then the form the locale's plural rules give.
const condition = /^\s*[{[]\s*([-?\d|*,.]*)\s*[}\]](.*)$/s
const categories = ['zero', 'one', 'two', 'few', 'many', 'other']

function matches(range, number) {
  if (range.includes(',')) {
    const [from, to] = range.split(',', 2)

    if ((to === '*' && number >= Number(from)) || (from === '*' && number <= Number(to))) return true
    if (number >= Number(from) && number <= Number(to)) return true
  }

  return range !== '' && Number(range) === number
}

const plurals = new Map()

function pluralRules(locale) {
  const key = resolveLocale(locale)

  if (!plurals.has(key)) {
    const rules = new Intl.PluralRules(key)
    const used = rules.resolvedOptions().pluralCategories

    plurals.set(key, { rules, order: categories.filter((category) => used.includes(category)) })
  }

  return plurals.get(key)
}

function pluralIndex(number, locale) {
  const { rules, order } = pluralRules(locale)

  return order.indexOf(rules.select(Math.abs(number)))
}

export function choice(text, count, values = {}, locale = null) {
  if (text == null) return ''

  const number = Number(count)
  const segments = String(text).split('|')
  const exact = segments.map((segment) => segment.match(condition)).find((match) => match && matches(match[1], number))

  let line = exact?.[2].trim()

  if (line === undefined) {
    const forms = segments.map((segment) => segment.replace(condition, '$2'))

    // CLDR has forms Laravel's strings leave out (pt's "many", for millions): those take the last form.
    line = forms.length === 1 ? forms[0] : forms[Math.min(pluralIndex(number, locale), forms.length - 1)]
  }

  return format(line, { count, ...values })
}
