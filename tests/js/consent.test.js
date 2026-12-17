// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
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

  it('pushes partial for a mixed choice', () => {
    consent({ analytics: 'granted', ads: 'denied' })

    expect(window.dataLayer.at(-1)).toEqual({ event: 'tallkit_consent', consent_state: 'partial' })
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
    expect(detail).toEqual({ state: 'granted', categories: { analytics: 'granted', ads: 'granted' } })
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

describe('consent per category', () => {
  const key = storageKey('consent')
  const updates = () => window.dataLayer.filter((entry) => entry[0] === 'consent').map((entry) => entry[2])

  it('grants or denies every signal with a string, as text', () => {
    consent()
    consent('denied')
    consent('anything')

    expect(updates()).toEqual([
      { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted', analytics_storage: 'granted' },
      { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' },
      { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' }
    ])
    expect(localStorage.getItem(key)).toBe('denied')
    expect(consent.state()).toBe('denied')
  })

  it('updates only the signals of the categories given', () => {
    consent({ analytics: 'granted', ads: 'denied' })
    consent({ ads: 'granted', other: 'granted' })

    expect(updates()).toEqual([
      { analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' },
      { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' }
    ])
    expect(localStorage.getItem(key)).toBe('granted')
  })

  it('stores each category and reports a mixed choice as partial', () => {
    consent({ analytics: 'granted', ads: 'denied' })

    expect(JSON.parse(localStorage.getItem(key))).toEqual({ analytics: 'granted', ads: 'denied' })
    expect(consent.state()).toBe('partial')
    expect(consent.state('analytics')).toBe('granted')
    expect(consent.state('ads')).toBe('denied')
  })

  it('counts a category never chosen as denied', () => {
    consent({ analytics: 'denied' })
    expect(consent.state()).toBe('denied')
    expect(consent.state('ads')).toBeNull()

    localStorage.clear()
    consent({ analytics: 'granted' })
    expect(consent.state()).toBe('partial')
    expect(JSON.parse(localStorage.getItem(key))).toEqual({ analytics: 'granted' })
  })

  it('reads the stored choice, old and new', () => {
    expect(consent.state()).toBeNull()
    expect(consent.state('analytics')).toBeNull()

    localStorage.setItem(key, 'granted')
    expect(consent.state()).toBe('granted')
    expect(consent.state('ads')).toBe('granted')

    localStorage.setItem(key, '{broken')
    expect(consent.state()).toBeNull()

    localStorage.setItem(key, '{"analytics":"maybe"}')
    expect(consent.state()).toBeNull()
  })

  it('dispatches the summary and the categories', () => {
    const listener = vi.fn()
    document.addEventListener(eventName('consent'), listener)

    consent({ analytics: 'granted', ads: 'denied' })
    consent('granted')

    document.removeEventListener(eventName('consent'), listener)

    expect(listener.mock.calls.map(([event]) => event.detail)).toEqual([
      { state: 'partial', categories: { analytics: 'granted', ads: 'denied' } },
      { state: 'granted', categories: { analytics: 'granted', ads: 'granted' } }
    ])
  })

  it('neither updates nor stores without a known category', () => {
    consent({ other: 'granted' })

    expect(window.dataLayer).toEqual([])
    expect(localStorage.getItem(key)).toBeNull()
  })
})
