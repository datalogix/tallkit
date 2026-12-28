// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { table } from '../../../resources/js/components/table'
import { fakeAlpine, html, mount } from '../alpine'

function setup(options = {}) {
  const root = html(`
    <div>
      <table>
        <thead>
          <tr>
            <th><input type="checkbox" /></th>
            <th data-tallkit-column-key="name" data-tallkit-column-toggleable data-tallkit-column-label="Person">Person</th>
            <th data-tallkit-column-key="email" data-tallkit-column-toggleable>Email</th>
            <th data-tallkit-column-key="score">Points</th>
          </tr>
        </thead>
        <tbody>
          <tr role="row" data-id="1"><td><input type="checkbox" data-role="row-selection" /></td><td data-tallkit-column-key="name">Ana</td></tr>
          <tr role="row" data-id="2"><td><input type="checkbox" data-role="row-selection" /></td><td data-tallkit-column-key="name">Bia</td></tr>
        </tbody>
      </table>
    </div>
  `)
  const data = table({ toggleable: true, ...options })

  data.$watch = vi.fn()
  mount(data, root)

  const events = []
  root.querySelector('table').addEventListener('selection-changed', (event) => events.push(event.detail))

  return { root, data, events, boxes: [...root.querySelectorAll('[data-role=row-selection]')] }
}

beforeEach(() => {
  fakeAlpine()
})

describe('table', () => {
  it('lists the columns the user can hide, in order, with their labels', () => {
    const { data } = setup()

    expect(data.columnsMenu()).toEqual([
      { name: 'name', label: 'Person' },
      { name: 'email', label: 'Email' }
    ])

    data.columnOrder = ['email', 'score', 'name']

    expect(data.columnsMenu().map((column) => column.name)).toEqual(['email', 'name'])
  })

  it('reads its own root, even when called from a nested scope', () => {
    const { root, data } = setup()

    expect(data.tableElement.call({ ...data, $root: document.body })).toBe(root.querySelector('table'))
  })

  it('announces the selection, and whether every result is selected', () => {
    const { data, events, boxes } = setup()

    boxes.forEach((box) => (box.checked = true))
    data._syncSelect()

    expect(events.at(-1)).toEqual({ ids: ['1', '2'], all: false })

    data.selectAllResults()

    expect(data.selectionAll).toBe(true)
    expect(events.at(-1)).toEqual({ ids: ['1', '2'], all: true })

    boxes[0].checked = false
    data._syncSelect()

    expect(data.selectionAll).toBe(false)
    expect(events.at(-1)).toEqual({ ids: ['2'], all: false })

    const count = events.length
    data._syncSelect()

    expect(events).toHaveLength(count)
  })

  it('keeps every result selected when another page of rows comes in', () => {
    const { root, data, events, boxes } = setup()

    boxes.forEach((box) => (box.checked = true))
    data._syncSelect()
    data.selectAllResults()

    root.querySelector('tbody').innerHTML = `
      <tr role="row" data-id="3"><td><input type="checkbox" data-role="row-selection" /></td><td>Caio</td></tr>
      <tr role="row" data-id="4"><td><input type="checkbox" data-role="row-selection" disabled /></td><td>Dani</td></tr>
    `
    data.update()

    const [caio, dani] = root.querySelectorAll('[data-role=row-selection]')

    expect(caio.checked).toBe(true)
    expect(dani.checked).toBe(false)
    expect(data.selectionAll).toBe(true)
    expect(data.selectedIds).toEqual(['1', '2', '3'])

    caio.checked = false
    data._syncSelect()

    expect(data.selectionAll).toBe(false)
    expect(data.selectedIds).toEqual(['1', '2'])
  })

  it('does not announce another page while every result is selected', () => {
    const { root, data, events, boxes } = setup()

    boxes.forEach((box) => (box.checked = true))
    data._syncSelect()
    data.selectAllResults()

    const count = events.length

    root.querySelector('tbody').innerHTML =
      `<tr role="row" data-id="3"><td><input type="checkbox" data-role="row-selection" /></td></tr>`
    data.update()

    expect(data.selectedIds).toEqual(['1', '2', '3'])
    expect(events).toHaveLength(count)

    root.querySelector('[data-role=row-selection]').checked = false
    data._syncSelect()

    expect(events.at(-1)).toEqual({ ids: ['1', '2'], all: false })
  })

  it('keeps every result selected across a page with no row to pick', () => {
    const { root, data, boxes } = setup()
    const tbody = root.querySelector('tbody')

    boxes.forEach((box) => (box.checked = true))
    data._syncSelect()
    data.selectAllResults()

    tbody.innerHTML = `<tr role="row" data-id="3"><td><input type="checkbox" data-role="row-selection" disabled /></td></tr>`
    data.update()

    expect(data.selectionAll).toBe(true)

    tbody.innerHTML = `<tr data-role="no-records"><td>No records</td></tr>`
    data.update()

    expect(data.selectionAll).toBe(true)

    tbody.innerHTML = `<tr role="row" data-id="5"><td><input type="checkbox" data-role="row-selection" /></td></tr>`
    data.update()

    expect(root.querySelector('[data-role=row-selection]').checked).toBe(true)
    expect(data.selectionAll).toBe(true)
  })

  it('stops checking rows at the max selection', () => {
    const { root, data, boxes } = setup({ maxSelection: 1 })

    boxes[0].checked = true
    data._syncSelect()

    expect(data.selectionFull).toBe(true)
    expect(boxes[1].disabled).toBe(true)

    boxes[0].checked = false
    data._syncSelect()

    expect(boxes[1].disabled).toBe(false)

    data.selectAllChecked = true
    data.toggleAll()

    expect(boxes.map((box) => box.checked)).toEqual([true, false])
    expect(boxes[1].disabled).toBe(true)
    expect(data.selectAllChecked).toBe(false)

    const locked = document.createElement('tr')
    locked.setAttribute('role', 'row')
    locked.dataset.id = '3'
    locked.innerHTML = '<td><input type="checkbox" data-role="row-selection" disabled /></td>'
    root.querySelector('tbody').append(locked)
    data.update()
    data.resetSelection()

    expect(boxes[1].disabled).toBe(false)
    expect(locked.querySelector('input').disabled).toBe(true)
  })

  it('does not select every result past the max selection', () => {
    const { data, boxes } = setup({ maxSelection: 1, allSelectable: false })

    boxes.forEach((box) => (box.checked = true))
    data._syncSelect()
    data.selectAllResults()

    expect(data.selectionAll).toBe(false)
  })

  it('selects every result only while the whole page is selected, and resets it with the selection', () => {
    const { data, boxes, events } = setup()

    data.selectAllResults()

    expect(data.selectionAll).toBe(false)
    expect(events).toHaveLength(0)

    boxes.forEach((box) => (box.checked = true))
    data._syncSelect()
    data.selectAllResults()
    data.resetSelection()

    expect(data.selectionAll).toBe(false)
    expect(data.selectedIds).toEqual([])
  })
})
