// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { bindableField } from '../../../resources/js/mixins/bindable-field'
import { dataKey } from '../../../resources/js/utils/naming'
import { fakeAlpine, html, mount } from '../alpine'

let hooks

beforeEach(() => {
  fakeAlpine()
  hooks = []
  window.Livewire = { hook: vi.fn((name, handler) => hooks.push([name, handler]) && (() => {})) }
})

afterEach(() => delete window.Livewire)

function setup() {
  const root = html(`<div><input type="hidden" wire:model="date" ${dataKey('picker')}></div>`)
  const data = { value: null, ...bindableField({ key: 'picker' }), onExternalValue: vi.fn(), $watch: () => {} }

  data.$wire = { $id: 'c1', get: () => null, $watch: () => {} }
  mount(data, root)

  const commit = (id, updates) =>
    hooks
      .filter(([name]) => name === 'commit')
      .forEach(([, handler]) =>
        handler({
          component: { id },
          commit: { updates },
          succeed: (callback) => callback({})
        })
      )

  return { data, commit }
}

describe('bindableField', () => {
  it('tells the component when a commit set its property, even to the same value', () => {
    const { data, commit } = setup()

    commit('c1', { other: 1 })
    commit('c2', { date: null })
    expect(data.onExternalValue).not.toHaveBeenCalled()

    commit('c1', { date: null })
    commit('c1', { 'date.start': null })
    expect(data.onExternalValue).toHaveBeenCalledTimes(2)
  })
})
