// @vitest-environment happy-dom
import { beforeAll, describe, expect, it } from 'vitest'
import { installCurrentLinkSync } from '../../../resources/js/utils/livewire'

beforeAll(() => installCurrentLinkSync())

const navigated = async () => {
  document.dispatchEvent(new Event('livewire:navigated'))
  await Promise.resolve()
}

describe('installCurrentLinkSync', () => {
  it('moves aria-current with data-current in a persisted element', async () => {
    document.body.innerHTML = `
      <div x-persist="nav">
        <a id="a" href="/a" wire:navigate aria-current="page">A</a>
        <a id="b" href="/b" wire:navigate data-current>B</a>
        <li id="s" aria-current="step">Step</li>
      </div>
      <a id="c" href="/c" aria-current="page">C</a>
    `

    await navigated()

    expect(document.getElementById('a').hasAttribute('aria-current')).toBe(false)
    expect(document.getElementById('b').getAttribute('aria-current')).toBe('page')
    expect(document.getElementById('s').getAttribute('aria-current')).toBe('step')
    expect(document.getElementById('c').getAttribute('aria-current')).toBe('page')
  })

  it('keeps a value other than page', async () => {
    document.body.innerHTML =
      '<div x-persist="nav"><a id="a" href="/a" data-current aria-current="location">A</a></div>'

    await navigated()

    expect(document.getElementById('a').getAttribute('aria-current')).toBe('location')
  })
})
