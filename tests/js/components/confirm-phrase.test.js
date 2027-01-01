// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from 'vitest'
import { confirmPhrase } from '../../../resources/js/components/confirm-phrase'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => {
  fakeAlpine()
})

describe('confirmPhrase', () => {
  it('matches only the exact phrase, around spaces aside, and forgets it when the dialog closes', () => {
    const dialog = html('<dialog><section></section></dialog>')
    const data = confirmPhrase(' ana@example.com ')

    mount(data, dialog.querySelector('section'))

    expect(data.matched).toBe(false)

    data.typed = 'Ana@example.com'
    expect(data.matched).toBe(false)

    data.typed = 'ana@example.co'
    expect(data.matched).toBe(false)

    data.typed = ' ana@example.com '
    expect(data.matched).toBe(true)

    dialog.dispatchEvent(new Event('close'))
    expect(data.typed).toBe('')
    expect(data.matched).toBe(false)

    data.typed = 'ana@example.com'
    dialog.dispatchEvent(new CustomEvent('closed'))
    expect(data.typed).toBe('')

    data.destroy()
    data.typed = 'ana@example.com'
    dialog.dispatchEvent(new Event('close'))
    dialog.dispatchEvent(new CustomEvent('closed'))
    expect(data.typed).toBe('ana@example.com')
  })
})
