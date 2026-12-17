import { PREFIX, emit, eventName, storageKey, getStoredText, setStoredText } from './utils'

export function consent(state = 'granted') {
  const value = state === 'granted' ? 'granted' : 'denied'

  window.dataLayer = window.dataLayer || []

  const update = { ad_storage: value, ad_user_data: value, ad_personalization: value, analytics_storage: value }

  window.gtag =
    window.gtag ||
    function () {
      window.dataLayer.push(arguments)
    }
  window.gtag('consent', 'update', update)
  window.dataLayer.push({ event: `${PREFIX}_consent`, consent_state: value })

  setStoredText(storageKey('consent'), value)

  emit(document, eventName('consent'), { state: value })
}

consent.state = () => {
  const value = getStoredText(storageKey('consent'))

  return value === 'granted' || value === 'denied' ? value : null
}

consent.open = () => {
  emit(document, eventName('consent-open'), { state: consent.state() })
}
