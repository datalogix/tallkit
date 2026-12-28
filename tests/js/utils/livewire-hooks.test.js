import { afterEach, describe, expect, it, vi } from 'vitest'
import { onLivewireHook, onLivewireMorphUpdating, onLivewireNavigated } from '../../../resources/js/utils/livewire'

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

describe('onLivewireHook', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('returns a stop that does nothing when the hook returns none', () => {
    vi.stubGlobal('window', { Livewire: { hook: () => undefined } })

    expect(onLivewireHook('commit', () => {})).toBeTypeOf('function')
  })
})

describe('onLivewireNavigated', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('listens to livewire:navigated on the document until stopped', () => {
    const listeners = new Map()
    vi.stubGlobal('document', {
      addEventListener: (type, callback) => listeners.set(type, callback),
      removeEventListener: (type, callback) => listeners.get(type) === callback && listeners.delete(type)
    })
    const callback = () => {}

    const stop = onLivewireNavigated(callback)
    expect(listeners.get('livewire:navigated')).toBe(callback)

    stop()
    expect(listeners.has('livewire:navigated')).toBe(false)
  })
})
