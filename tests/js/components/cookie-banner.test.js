// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from 'vitest'
import { cookieBanner } from '../../../resources/js/components/cookie-banner'
import { mount } from '../alpine'

function setup() {
  document.body.innerHTML = `
    <main id="t-main"><a id="t-link" href="#">Link</a></main>
    <section id="t-banner"><button id="t-accept">Accept</button><button id="t-customize">Customize</button></section>
    <dialog id="t-dialog"><button id="t-save">Save</button></dialog>`

  // happy-dom has no layout: everything connected counts as shown.
  document.querySelectorAll('*').forEach((el) => (el.getClientRects = () => [{}]))

  return mount(cookieBanner(), document.getElementById('t-banner'))
}

afterEach(() => {
  document.body.innerHTML = ''
  localStorage.clear()
})

describe('cookieBanner', () => {
  it('moves the focus to the main content after a choice on its first show, not to the page', () => {
    const banner = setup()

    document.getElementById('t-accept').focus()
    banner.close()

    expect(banner.open).toBe(false)
    expect(document.activeElement.id).toBe('t-main')
  })

  it('gives the focus back to what opened it again', () => {
    const banner = setup()

    document.getElementById('t-link').focus()
    banner.show()
    document.getElementById('t-accept').focus()
    banner.close()

    expect(document.activeElement.id).toBe('t-link')
  })

  it('takes the focus the preferences dialog gives back to its trigger in the closing banner', () => {
    const banner = setup()

    document.getElementById('t-save').focus()
    banner.close()

    expect(document.activeElement.id).toBe('t-save')

    document.getElementById('t-customize').focus()

    expect(document.activeElement.id).toBe('t-main')
  })

  it('leaves the focus alone when it is elsewhere on the page', () => {
    const banner = setup()

    document.getElementById('t-link').focus()
    banner.close()

    document.getElementById('t-link').focus()

    expect(document.activeElement.id).toBe('t-link')
  })
})
