// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from 'vitest'
import { alertComponent } from '../../../resources/js/components/alert-component'
import { fakeAlpine, html, mount } from '../alpine'

describe('alert component', () => {
  const checkVisibility = Element.prototype.checkVisibility

  afterEach(() => {
    Element.prototype.checkVisibility = checkVisibility
  })

  it('starts in a browser without checkVisibility', () => {
    fakeAlpine()
    delete Element.prototype.checkVisibility
    const root = html('<div aria-live="polite">Saved</div>')

    expect(() => mount(alertComponent(), root)).not.toThrow()
  })
})
