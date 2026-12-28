// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { announce } from '../../../resources/js/utils/announce'

const region = (priority) => document.querySelector(`[data-tallkit-announcer="${priority}"]`)

describe('announce', () => {
  beforeEach(() => vi.useFakeTimers())
  afterEach(() => vi.useRealTimers())

  it('reads texts sent together as one message, per priority', () => {
    announce('Saved')
    announce('Two files added!')
    announce('Error', 'assertive')

    vi.advanceTimersByTime(50)

    expect(region('polite').textContent).toBe('Saved. Two files added!')
    expect(region('assertive').textContent).toBe('Error')

    announce('Done')
    vi.advanceTimersByTime(50)

    expect(region('polite').textContent).toBe('Done')
  })

  it('ignores empty texts', () => {
    announce('')
    announce(null)

    expect(vi.getTimerCount()).toBe(0)
  })
})
