// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest'
import { timeline } from '../../../resources/js/components/timeline'
import { html } from '../alpine'

function setup(count, max) {
  const root = html(`<div><ol>${'<li></li>'.repeat(count)}</ol></div>`)
  const list = root.querySelector('ol')
  const data = Object.assign(timeline({ max }), { $el: root, $refs: { list } })

  data.init()

  return { list, data, hidden: () => [...list.children].map((item) => item.hidden) }
}

const flush = () => new Promise((resolve) => setTimeout(resolve))

describe('timeline', () => {
  it('hides the items past max and counts them', () => {
    const { data, hidden } = setup(5, 2)

    expect(hidden()).toEqual([false, false, true, true, true])
    expect(data.hidden).toBe(3)
  })

  it('shows every item and moves the focus to the first one revealed', () => {
    const { list, data, hidden } = setup(4, 2)

    data.expand()

    expect(hidden()).toEqual([false, false, false, false])
    expect(data.hidden).toBe(0)
    expect(document.activeElement).toBe(list.children[2])
  })

  it('works the hidden items out again when the list changes', async () => {
    const { list, data, hidden } = setup(3, 2)

    list.append(document.createElement('li'))
    list.children[2].removeAttribute('hidden')
    await flush()

    expect(hidden()).toEqual([false, false, true, true])
    expect(data.hidden).toBe(2)

    data.destroy()
  })
})
