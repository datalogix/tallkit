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
          ? amount.toFixed(Math.min(precision + 2, 20))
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
