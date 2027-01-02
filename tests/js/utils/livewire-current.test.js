// @vitest-environment happy-dom
import { beforeAll, describe, expect, it } from 'vitest'
import { installCurrentLinkSync } from '../../../resources/js/utils/livewire'

beforeAll(() => installCurrentLinkSync())

const navigated = async (url, navigating = true) => {
  if (url) history.replaceState(null, '', url)
  if (navigating) document.dispatchEvent(new Event('livewire:navigating'))
  document.dispatchEvent(new Event('livewire:navigated'))
  await Promise.resolve()
}

const state = (id) => {
  const el = document.getElementById(id)

  return `${el.hasAttribute('data-current') ? 'D' : '-'}${el.getAttribute('aria-current') ?? '-'}`
}

const nav = `
  <div x-persist="nav">
    <a id="exact" href="/users" wire:navigate data-tallkit-current="exact">Users</a>
    <a id="section" href="/users" wire:navigate data-tallkit-current="prefix" data-current aria-current="page">Section</a>
    <a id="tab-a" href="/reports?tab=a" wire:navigate data-tallkit-current="prefix">A</a>
    <a id="tab-b" href="/reports?tab=b" wire:navigate data-tallkit-current="prefix">B</a>
    <a id="any-tab" href="/reports?tab=c" wire:navigate data-tallkit-current="prefix path">Any</a>
    <a id="step" href="/users" wire:navigate wire:current.ignore data-current aria-current="step">Step</a>
    <a id="hash" href="#top" data-current aria-current="location">Top</a>
    <a id="livewire" href="/other" wire:navigate data-current aria-current="page">Other</a>
  </div>
  <a id="outside" href="/users" wire:navigate data-tallkit-current="exact">Outside</a>
`

describe('installCurrentLinkSync', () => {
  it('leaves the links alone on the first load, when Livewire fires livewire:navigated without navigating', async () => {
    history.replaceState(null, '', '/elsewhere')
    document.body.innerHTML = nav

    await navigated(null, false)

    expect(state('section')).toBe('Dpage')
    expect(state('livewire')).toBe('Dpage')
  })

  it('follows the new URL by the rule the server used, on the persisted links tallkit marked only', async () => {
    document.body.innerHTML = nav

    await navigated('/users/5')

    expect(state('exact')).toBe('--')
    expect(state('section')).toBe('Dpage')
    expect(state('step')).toBe('Dstep')
    expect(state('hash')).toBe('Dlocation')
    expect(state('livewire')).toBe('Dpage')
    expect(state('outside')).toBe('--')

    await navigated('/reports?tab=b&page=2')

    expect(state('section')).toBe('--')
    expect(state('tab-a')).toBe('--')
    expect(state('tab-b')).toBe('Dpage')
    expect(state('any-tab')).toBe('Dpage')

    await navigated('/users')

    expect(state('exact')).toBe('Dpage')
    expect(state('section')).toBe('Dpage')
    expect(state('tab-b')).toBe('--')
  })
})
