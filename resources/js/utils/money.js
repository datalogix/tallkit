import currencies from './currencies.json'
import { resolveLocale } from './locale'

export function moneyFormat({ delimiter = ',', thousands = '.', precision = 2, as = 'decimal' } = {}) {
  const toDecimal = (text) => {
    let value = String(text ?? '').trim()

    if (thousands) value = value.split(thousands).join('')
    if (delimiter) value = value.split(delimiter).join('.')

    const negative = value.startsWith('-')
    const [integer = '', fraction = ''] = value.replace(/[^0-9.]/g, '').split('.')
    const digits = integer.replace(/^0+(?=\d)/, '')

    if (digits === '' && fraction === '') return null

    const kept = fraction.slice(0, precision)
    const decimal = kept ? `${digits || '0'}.${kept}` : digits || '0'

    return negative ? `-${decimal}` : decimal
  }

  const toValue = (text) => {
    const decimal = toDecimal(text)

    if (decimal === null || as !== 'cents') return decimal

    const [integer, fraction = ''] = decimal.replace('-', '').split('.')
    const digits = (integer + fraction.padEnd(precision, '0')).replace(/^0+(?=\d)/, '')
    const cents = Number(digits)
    const sign = decimal.startsWith('-') ? '-' : ''

    return Number.isSafeInteger(cents) ? (sign ? -cents : cents) : sign + digits
  }

  const toDisplay = (amount) => {
    if (amount === null || amount === undefined || amount === '') return ''

    const text =
      typeof amount === 'number'
        ? Number.isFinite(amount)
          ? // toFixed() writes 1e21 and above in exponent notation: those are whole numbers, written out by BigInt.
            Math.abs(amount) >= 1e21
            ? BigInt(amount).toString()
            : amount.toFixed(Math.min(precision + 2, 20))
          : ''
        : String(amount).trim()

    const match = /^(-?)(\d*)(?:\.(\d*))?$/.exec(text)

    if (!match || (match[2] === '' && !match[3])) return ''

    const [, minus, integer, fraction = ''] = match
    let scaled = BigInt((integer || '0') + fraction.slice(0, precision).padEnd(precision, '0'))

    if ((fraction[precision] ?? '0') >= '5') scaled += 1n

    const digits = scaled.toString().padStart(precision + 1, '0')
    const whole = precision ? digits.slice(0, -precision) : digits
    const decimals = precision ? digits.slice(-precision) : ''
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, thousands ?? '')

    return `${minus && scaled !== 0n ? '-' : ''}${grouped}${decimals ? delimiter + decimals : ''}`
  }

  const fromValue = (value) => {
    if (as !== 'cents' || value === null || value === '' || value === undefined) return toDisplay(value)

    const match = /^(-?)(\d+)$/.exec(String(value).trim())

    if (!match) return toDisplay(Number(value) / 10 ** precision)

    const digits = match[2].padStart(precision + 1, '0')

    return toDisplay(`${match[1]}${precision ? `${digits.slice(0, -precision)}.${digits.slice(-precision)}` : digits}`)
  }

  return { toValue, fromValue }
}

// How a currency is written, from the table TALLKit::currencyFormat() reads too.
export function currencyFormat(currency = null) {
  const locale = resolveLocale()
  const code = String(
    currency ?? currencies.locales[locale] ?? currencies.languages[locale.split('-')[0]] ?? currencies.default
  ).toUpperCase()
  const format = currencies.currencies[code]

  return format ? { code, ...format } : null
}

// An amount of money as text, as TALLKit::formatMoney() writes it: "R$ 1.234,56" for BRL. The second argument is
// the options or just the currency: formatMoney(total, 'USD').
export function formatMoney(amount, options = {}) {
  const { currency = null, cents = false } = typeof options === 'string' ? { currency: options } : (options ?? {})
  const value = moneyAmount(amount)

  if (value === null) return ''

  const format = currencyFormat(currency) ?? {
    symbol: String(currency ?? '').toUpperCase(),
    ...localeSeparators(resolveLocale()),
    position: 'prepend',
    precision: 2
  }

  const text = moneyFormat({
    delimiter: format.delimiter || '.',
    thousands: format.thousands,
    precision: format.precision,
    as: cents ? 'cents' : 'decimal'
  }).fromValue(value)
  const number = text.replace(/^-/, '')
  const money = format.position === 'append' ? `${number}\u00a0${format.symbol}` : `${format.symbol}\u00a0${number}`

  return text.startsWith('-') ? `-${money}` : money
}

// The amounts PHP's is_numeric() takes: a plain decimal string stays as written (no float rounding), any other
// ("1e3", "+5") becomes a number; null for anything else, a boolean or a value that is not finite.
function moneyAmount(amount) {
  if (typeof amount === 'bigint') return String(amount)
  if (typeof amount === 'number') return Number.isFinite(amount) ? amount : null
  if (typeof amount !== 'string') return null

  const text = amount.trim()

  if (/^-?(?:\d+\.?\d*|\.\d+)$/.test(text)) return text
  if (!/^[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?$/i.test(text)) return null

  const number = Number(text)

  return Number.isFinite(number) ? number : null
}

// The separators of a locale, for the currencies outside the table: made once per locale.
const separators = new Map()

function localeSeparators(locale) {
  if (!separators.has(locale)) {
    const parts = new Intl.NumberFormat(locale).formatToParts(1000.1)

    separators.set(locale, {
      delimiter: parts.find((part) => part.type === 'decimal')?.value ?? '.',
      thousands: parts.find((part) => part.type === 'group')?.value ?? ','
    })
  }

  return separators.get(locale)
}
