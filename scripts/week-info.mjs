// `node scripts/week-info.mjs` after a Node (ICU) update: PHP and JS read the first day of the week from this one table.
import { writeFileSync } from 'node:fs'
import process from 'node:process'
import { URL } from 'node:url'

const letters = 'abcdefghijklmnopqrstuvwxyz'.split('')
const pairs = letters.flatMap((first) => letters.map((second) => first + second))
// Region aliases (BU is MM) are left out; old language codes (iw for he) stay, as PHP reads them as written.
const canonical = (tag) => Intl.getCanonicalLocales(tag)[0] === tag
const firstDay = (locale) => {
  const info = locale.weekInfo ?? locale.getWeekInfo()

  return info.firstDay % 7
}

const regions = {}
const languages = {}

for (const code of pairs.map((pair) => pair.toUpperCase())) {
  if (!canonical(`und-${code}`)) continue

  const day = firstDay(new Intl.Locale(`und-${code}`))

  if (day !== 1) regions[code] = day
}

for (const code of pairs) {
  const region = new Intl.Locale(code).maximize().region

  if (region && region !== 'ZZ' && (regions[region] ?? 1) !== 1) languages[code] = regions[region]
}

writeFileSync(
  new URL('../resources/js/utils/week-info.json', import.meta.url),
  `${JSON.stringify({ cldr: process.versions.cldr, regions, languages }, null, 4)}\n`
)
