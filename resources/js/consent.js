import { PREFIX, emit, eventName, storageKey, getStoredText, setStoredText } from './utils'

// Google's consent signals behind each category; tk:google.consent maps them the same way.
const SIGNALS = {
  analytics: ['analytics_storage'],
  ads: ['ad_storage', 'ad_user_data', 'ad_personalization']
}

const CATEGORIES = Object.keys(SIGNALS)

const normalize = (value) => (value === 'granted' ? 'granted' : 'denied')

function readCategories() {
  const text = getStoredText(storageKey('consent'))

  if (text === 'granted' || text === 'denied') {
    return Object.fromEntries(CATEGORIES.map((category) => [category, text]))
  }

  let stored = null

  try {
    stored = JSON.parse(text)
  } catch {}

  if (!stored || typeof stored !== 'object') return {}

  return Object.fromEntries(
    CATEGORIES.filter((category) => stored[category] === 'granted' || stored[category] === 'denied').map((category) => [
      category,
      stored[category]
    ])
  )
}

function summarize(categories) {
  if (!CATEGORIES.some((category) => category in categories)) return null

  // A category never chosen keeps Google's default, denied.
  const values = CATEGORIES.map((category) => categories[category] ?? 'denied')

  if (values.every((value) => value === 'granted')) return 'granted'
  if (values.every((value) => value === 'denied')) return 'denied'

  return 'partial'
}

// tallkit.consent(): sends a Google consent update (defining gtag when the page has none), stores the choice and
// dispatches tallkit:consent. Anything but 'granted' is 'denied'; an object updates only the categories it names.
export function consent(state = 'granted') {
  const choice =
    state !== null && typeof state === 'object'
      ? Object.fromEntries(
          CATEGORIES.filter((category) => state[category] !== undefined).map((category) => [
            category,
            normalize(state[category])
          ])
        )
      : Object.fromEntries(CATEGORIES.map((category) => [category, normalize(state)]))

  const update = {}

  for (const category in choice) {
    for (const signal of SIGNALS[category]) update[signal] = choice[category]
  }

  window.dataLayer = window.dataLayer || []

  window.gtag =
    window.gtag ||
    function () {
      window.dataLayer.push(arguments)
    }

  if (Object.keys(update).length) window.gtag('consent', 'update', update)

  const categories = { ...readCategories(), ...choice }
  const summary = summarize(categories)
  const complete = CATEGORIES.every((category) => category in categories)

  // Stored as plain text when every category agrees, as before, and as JSON otherwise.
  if (summary !== null) {
    setStoredText(storageKey('consent'), complete && summary !== 'partial' ? summary : JSON.stringify(categories))
  }

  if (Object.keys(update).length) window.dataLayer.push({ event: `${PREFIX}_consent`, consent_state: summary })

  emit(document, eventName('consent'), { state: summary, categories })
}

// The stored choice, 'granted', 'denied' or 'partial', or a category's; null when nothing was chosen.
consent.state = (category = null) => {
  const categories = readCategories()

  if (category !== null) return categories[category] ?? null

  return summarize(categories)
}

// Asks the consent banner to show again (tallkit:consent-open); the stored choice stays until a new one.
consent.open = () => {
  emit(document, eventName('consent-open'), { state: consent.state() })
}
