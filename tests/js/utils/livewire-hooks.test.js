import { afterEach, describe, expect, it, vi } from 'vitest'
import { onLivewireMorphUpdating } from '../../../resources/js/utils/livewire'

describe('onLivewireMorphUpdating', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('returns a stop that does nothing without Livewire', () => {
    vi.stubGlobal('window', {})

    expect(() => onLivewireMorphUpdating(() => {})()).not.toThrow()
  })

  it('adds the handler to the morph.updating hook and returns its stop', () => {
    const stop = vi.fn()
    const hook = vi.fn(() => stop)
    const handler = () => {}

    vi.stubGlobal('window', { Livewire: { hook } })

    expect(onLivewireMorphUpdating(handler)).toBe(stop)
    expect(hook).toHaveBeenCalledWith('morph.updating', handler)
  })
})
