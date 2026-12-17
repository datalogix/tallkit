// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from 'vitest'
import { consent } from '../../resources/js/consent'
import { eventName, storageKey } from '../../resources/js/utils'

afterEach(() => {
  delete window.dataLayer
  delete window.gtag
  localStorage.clear()
})

describe('consent', () => {
  it.each(['granted', 'denied'])('pushes the %s choice to the dataLayer after the consent update', (state) => {
    consent(state)

    const [update, event] = window.dataLayer

    expect(Array.from(update)).toEqual([
      'consent',
      'update',
      { ad_storage: state, ad_user_data: state, ad_personalization: state, analytics_storage: state }
    ])
    expect(event).toEqual({ event: 'tallkit_consent', consent_state: state })
  })

  it('pushes denied for any other value', () => {
    consent('maybe')

    expect(window.dataLayer.at(-1)).toEqual({ event: 'tallkit_consent', consent_state: 'denied' })
  })

  it('stores the choice and dispatches the DOM event', () => {
    let detail = null
    const listener = (e) => (detail = e.detail)
    document.addEventListener(eventName('consent'), listener)

    consent()

    document.removeEventListener(eventName('consent'), listener)
    expect(detail).toEqual({ state: 'granted' })
    expect(localStorage.getItem(storageKey('consent'))).toBe('granted')
    expect(consent.state()).toBe('granted')
  })
})

describe('consent.open', () => {
  const open = () => {
    let detail = null
    const listener = (e) => (detail = e.detail)
    document.addEventListener(eventName('consent-open'), listener)

    consent.open()

    document.removeEventListener(eventName('consent-open'), listener)

    return detail
  }

  it('opens the choice again without changing the stored choice or the signals', () => {
    consent('denied')
    const pushed = window.dataLayer.length

    expect(open()).toEqual({ state: 'denied' })
    expect(consent.state()).toBe('denied')
    expect(window.dataLayer).toHaveLength(pushed)
  })

  it('opens the choice before the user chose', () => {
    expect(open()).toEqual({ state: null })
  })
})
