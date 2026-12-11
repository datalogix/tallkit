// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { confirmDialog } from '../../resources/js/components/confirm'
import { confirm } from '../../resources/js/confirm'
import { dataKey, eventName } from '../../resources/js/utils'
import { html } from './alpine'

const defaults = {
  name: 'confirm-1',
  title: 'Are you sure?',
  message: 'Do you really want to proceed with this action?',
  confirmLabel: 'Confirm',
  cancelLabel: 'Cancel'
}

afterEach(() => {
  vi.restoreAllMocks()
  delete window.Alpine
  delete window.confirm
  document.body.innerHTML = ''
})

describe('confirmDialog', () => {
  let shown

  beforeEach(() => {
    shown = []
    document.addEventListener(eventName('modal-show'), (e) => shown.push(e.detail.name))
  })

  it('opens its modal and resolves with the answer', async () => {
    const dialog = confirmDialog(defaults)
    const answer = dialog.ask({ message: 'Delete it?' })

    expect(shown).toContain('confirm-1')
    expect(dialog.message).toBe('Delete it?')

    dialog.answer(true)

    await expect(answer).resolves.toBe(true)
    expect(dialog.pending).toBeNull()
  })

  it('takes the texts of the question and keeps the defaults for the others', () => {
    const dialog = confirmDialog(defaults)

    dialog.ask({ title: 'Delete project?', confirm: 'Delete', cancel: 'Keep', danger: true })

    expect(dialog).toMatchObject({
      title: 'Delete project?',
      message: defaults.message,
      confirmLabel: 'Delete',
      cancelLabel: 'Keep',
      danger: true
    })
  })

  it('goes back to the defaults on the next question', () => {
    const dialog = confirmDialog(defaults)

    dialog.ask({ title: 'Delete project?', danger: true })
    dialog.answer(false)
    dialog.ask()

    expect(dialog).toMatchObject({ title: defaults.title, confirmLabel: 'Confirm', danger: false })
  })

  it('answers false to a question still open when another comes', async () => {
    const dialog = confirmDialog(defaults)
    const first = dialog.ask({ message: 'First?' })
    const second = dialog.ask({ message: 'Second?' })

    await expect(first).resolves.toBe(false)

    dialog.answer(true)

    await expect(second).resolves.toBe(true)
  })

  it('ignores an answer with no question open', () => {
    expect(() => confirmDialog(defaults).answer(true)).not.toThrow()
  })
})

describe('confirm', () => {
  it('asks through the dialog on the page', async () => {
    const dialog = html(`<div ${dataKey('confirm')}></div>`)
    const ask = vi.fn(() => Promise.resolve(true))
    window.Alpine = { $data: vi.fn(() => ({ ask })) }

    await expect(confirm({ message: 'Delete it?', danger: true })).resolves.toBe(true)
    expect(window.Alpine.$data).toHaveBeenCalledWith(dialog)
    expect(ask).toHaveBeenCalledWith({ message: 'Delete it?', danger: true })
  })

  it('takes a string as the message', () => {
    html(`<div ${dataKey('confirm')}></div>`)
    const ask = vi.fn(() => Promise.resolve(false))
    window.Alpine = { $data: () => ({ ask }) }

    confirm('Delete it?')

    expect(ask).toHaveBeenCalledWith({ message: 'Delete it?' })
  })

  it("falls back to the browser's confirm without the dialog", async () => {
    window.Alpine = { $data: vi.fn() }
    window.confirm = vi.fn(() => true)

    await expect(confirm({ title: 'Delete project?' })).resolves.toBe(true)
    expect(window.confirm).toHaveBeenCalledWith('Delete project?')
    expect(window.Alpine.$data).not.toHaveBeenCalled()
  })

  it("falls back to the browser's confirm before Alpine starts", async () => {
    html(`<div ${dataKey('confirm')}></div>`)
    window.confirm = vi.fn(() => false)

    await expect(confirm('Delete it?')).resolves.toBe(false)
    expect(window.confirm).toHaveBeenCalledWith('Delete it?')
  })
})
