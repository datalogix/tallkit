// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from 'vitest'
import { upload } from '../../../resources/js/components/upload'
import { fakeAlpine, html, mount } from '../alpine'

beforeEach(() => fakeAlpine())

function setup(options = {}, attributes = 'required') {
  const root = html(`<div><input type="file" ${attributes}></div>`)
  const input = root.querySelector('input')
  const data = upload({ droppable: false, ...options })

  data.$refs = { fileInput: input }
  mount(data, root)

  const rerun = () => window.Alpine.effect.mock.calls.forEach(([callback]) => callback())

  return { data, input, rerun }
}

describe('upload', () => {
  it('lets the files shown satisfy required, since the input is empty after an upload or with kept files', () => {
    const { data, input, rerun } = setup({ files: [{ name: 'a.pdf', value: 'docs/a.pdf' }] })

    expect(input.required).toBe(false)

    data.files[0].status = 'error'
    rerun()
    expect(input.required).toBe(true)

    data.files = []
    rerun()
    expect(input.required).toBe(true)

    data.files = [{ status: 'done' }]
    rerun()
    expect(input.required).toBe(false)
  })

  it('leaves an optional input alone', () => {
    const { input } = setup({ files: [] }, '')

    expect(input.required).toBe(false)
    expect(window.Alpine.effect).not.toHaveBeenCalled()
  })
})
