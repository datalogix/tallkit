// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { datetimePicker } from '../../../resources/js/components/datetime-picker'
import { editorField } from '../../../resources/js/mixins/editor'
import { dataKey } from '../../../resources/js/utils/naming'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => fakeAlpine())

describe('label click', () => {
  it('focuses an editor whose label points at its hidden field', () => {
    const root = html(`<div>
      <label for="body">Body</label>
      <div><textarea id="body" ${dataKey('control')} class="hidden"></textarea></div>
    </div>`)
    const labelEl = root.querySelector('label')
    const focus = vi.fn()
    const field = mount(Object.assign(editorField(), { getEditor: () => ({ focus }) }), root.lastElementChild)

    Object.assign(field, { $wire: null })
    field.initField()

    labelEl.click()
    expect(focus).toHaveBeenCalledTimes(1)

    field.stopFollowingField()
    labelEl.click()
    expect(focus).toHaveBeenCalledTimes(1)
  })

  it('focuses the date of a datetime picker from its legend', () => {
    const root = html(
      `<div><fieldset><legend>When</legend><button type="button" ${dataKey('control')}>Pick</button></fieldset></div>`
    )
    const data = datetimePicker()

    data.$watch = () => {}
    mount(data, root)

    root.querySelector('legend').click()
    expect(document.activeElement).toBe(root.querySelector('button'))
  })
})
