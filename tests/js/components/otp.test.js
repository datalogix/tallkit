// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from 'vitest'
import { otp } from '../../../resources/js/components/otp'
import { dataKey } from '../../../resources/js/utils/naming'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => fakeAlpine())

describe('otp', () => {
  it('submits the whole code with submit="auto", the hidden field written first', () => {
    const form = html(`<form><div>
      <input type="hidden" name="code" ${dataKey('otp-field')}>
      <input data-charset="numeric"><input data-charset="numeric"><input data-charset="numeric">
    </div></form>`)
    const posted = []

    form.requestSubmit = () => posted.push(new FormData(form).get('code'))

    // Alpine runs the value's watcher after the current tick: here it never runs.
    const data = Object.assign(otp('auto'), { $watch: () => {} })

    mount(data, form.firstElementChild)

    const boxes = data.inputs

    ;['1', '2', '3'].forEach((digit, index) => {
      boxes[index].value = digit
      boxes[index].dispatchEvent(new Event('input'))
    })

    expect(posted).toEqual(['123'])
  })
})
