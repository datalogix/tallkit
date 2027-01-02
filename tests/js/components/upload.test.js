// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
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

  it('counts a file still uploading as no file for required', () => {
    const { data, input, rerun } = setup({ files: [] })

    data.files = [{ status: 'uploading' }]
    rerun()
    expect(input.required).toBe(true)

    data.files = [{ status: 'done' }]
    rerun()
    expect(input.required).toBe(false)
  })

  it('holds the form and its submit buttons while a file uploads', () => {
    const root = html(
      '<form><div><input type="file"></div><button type="submit" data-tallkit-button-loading></button><button type="submit" disabled data-tallkit-button-loading></button></form>'
    )
    const [ready, disabled] = root.querySelectorAll('button')
    const data = upload({ droppable: false })
    const submitted = vi.fn((event) => event.preventDefault())

    data.$refs = { fileInput: root.querySelector('input') }
    root.addEventListener('submit', submitted)
    mount(data, root.firstElementChild)

    const rerun = () => window.Alpine.effect.mock.calls.forEach(([callback]) => callback())

    data.files = [{ status: 'uploading' }]
    rerun()
    expect(ready.disabled).toBe(true)
    root.requestSubmit()
    expect(submitted).not.toHaveBeenCalled()

    data.files = [{ status: 'done' }]
    rerun()
    expect(ready.disabled).toBe(false)
    expect(disabled.disabled).toBe(true)
    root.requestSubmit()
    expect(submitted).toHaveBeenCalledTimes(1)

    data.files = [{ status: 'queued' }]
    rerun()
    data.destroy()
    expect(ready.disabled).toBe(false)
  })

  describe('bound to Livewire', () => {
    let interceptors
    let uploads

    beforeEach(() => {
      interceptors = []
      uploads = []
      window.Livewire = { hook: () => () => {}, interceptAction: (callback) => (interceptors.push(callback), () => {}) }
    })

    afterEach(() => {
      delete window.Livewire
    })

    function wired() {
      const root = html('<div><input type="file"></div>')
      const data = upload({ droppable: false, wireModel: 'photo', uploadFailedMessage: 'Upload failed.' })

      data.$refs = { fileInput: root.querySelector('input') }
      data.$wire = {
        $id: 'c1',
        get: () => null,
        set: () => {},
        upload: (name, file, finish, error, progress, cancel) =>
          uploads.push({ name, finish, error, progress, cancel }),
        cancelUpload: vi.fn(() => uploads.shift()?.cancel())
      }
      mount(data, root)

      return data
    }

    // What Livewire does with an upload action: the interceptors see it, then the request ends.
    function act(name, outcome, params = ['photo']) {
      const callbacks = { onError: [], onFailure: [] }

      interceptors.forEach((callback) =>
        callback({
          action: { component: { id: 'c1' }, name, params },
          onError: (cb) => callbacks.onError.push(cb),
          onFailure: (cb) => callbacks.onFailure.push(cb)
        })
      )
      callbacks[outcome].forEach((cb) => cb({}))
    }

    it('shows an error when the network fails mid-upload, instead of leaving it uploaded-looking', () => {
      const data = wired()

      data.addFiles([new File(['x'], 'a.txt', { type: 'text/plain' })])
      expect(data.files[0].status).toBe('uploading')

      uploads[0].progress({ detail: { progress: 100 } })
      act('_uploadErrored', 'onFailure')

      expect(data.$wire.cancelUpload).toHaveBeenCalledWith('photo')
      expect(data.files[0].status).toBe('error')
      expect(data.files[0].error).toBe('Upload failed.')
      expect(data.hasPendingUploads()).toBe(false)
      expect(data.canRetry(data.files[0])).toBe(true)
    })

    it('leaves the uploads of another property and a cancel by the user alone', () => {
      const data = wired()

      data.addFiles([new File(['x'], 'a.txt', { type: 'text/plain' })])
      act('_finishUpload', 'onFailure', ['other'])
      expect(data.files[0].status).toBe('uploading')

      data.cancelUpload(data.files[0].id)
      expect(data.files[0].status).toBe('cancelled')
    })
  })
})
