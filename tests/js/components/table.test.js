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
    const { root, data, boxes } = setup()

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

  it('hands the focus from a bar the reset hides to the header checkbox, or the first row', () => {
    const { root, data, boxes } = setup()
    const bar = document.createElement('div')
    bar.setAttribute('data-tallkit-table-bulk-actions', '')
    bar.innerHTML = '<button>Delete</button><dialog><button>Confirm</button></dialog>'
    root.append(bar)

    boxes[0].checked = true
    data._syncSelect()
    bar.querySelector('button').focus()
    data.resetSelection()

    expect(data.selectedIds).toEqual([])
    expect(document.activeElement).toBe(root.querySelector('thead input'))

    root.querySelector('thead input').disabled = true
    bar.querySelector('button').focus()
    data.resetSelection()

    expect(document.activeElement).toBe(boxes[0])

    const dialog = bar.querySelector('dialog')
    dialog.setAttribute('open', '')
    dialog.querySelector('button').focus()
    data.resetSelection()

    expect(document.activeElement).toBe(dialog.querySelector('button'))

    boxes[1].focus()
    dialog.removeAttribute('open')
    dialog.dispatchEvent(new Event('close'))

    expect(document.activeElement).toBe(boxes[1])

    dialog.setAttribute('open', '')
    dialog.querySelector('button').focus()
    data.resetSelection()
    dialog.removeAttribute('open')
    bar.querySelector('button').focus()
    dialog.dispatchEvent(new Event('close'))

    expect(document.activeElement).toBe(boxes[0])

    dialog.setAttribute('open', '')
    dialog.querySelector('button').focus()
    data.resetSelection()
    dialog.removeAttribute('open')
    bar.querySelector('button').focus()
    dialog.dispatchEvent(new CustomEvent('closed'))

    expect(document.activeElement).toBe(boxes[0])

    boxes[1].focus()
    dialog.dispatchEvent(new Event('close'))

    expect(document.activeElement).toBe(boxes[1])

    const outside = document.createElement('button')
    root.append(outside)
    outside.focus()
    data.resetSelection()

    expect(document.activeElement).toBe(outside)
  })

  it('unchecks the page when the header asks to check past the max selection', () => {
    const { root, data, boxes } = setup({ maxSelection: 1 })

    boxes[0].checked = true
    data._syncSelect()

    data.selectAllChecked = true
    data.toggleAll()

    expect(boxes.map((box) => box.checked)).toEqual([false, false])
    expect(data.selectedIds).toEqual([])
    expect(data.selectAllChecked).toBe(false)
    expect(boxes[1].disabled).toBe(false)

    root.querySelector('tbody').innerHTML = `
      <tr role="row" data-id="3"><td><input type="checkbox" data-role="row-selection" /></td><td>Caio</td></tr>
    `
    data.selectedIds = ['9']
    data.update()

    data.selectAllChecked = true
    data.toggleAll()

    expect(root.querySelector('[data-role=row-selection]').checked).toBe(false)
    expect(data.selectedIds).toEqual(['9'])
    expect(data.selectAllChecked).toBe(false)
  })

  it('does not select every result past the max selection', () => {
    const { data, boxes } = setup({ maxSelection: 1, allSelectable: false })

    boxes.forEach((box) => (box.checked = true))
    data._syncSelect()
    data.selectAllResults()

    expect(data.selectionAll).toBe(false)
  })

  it('keeps the state of its own rows through a Livewire morph with one hook', () => {
    const hooks = []
    window.Livewire = { hook: (name, handler) => name === 'morph.updating' && hooks.push(handler) }

    try {
      const { root, boxes } = setup({ maxSelection: 1 })
      const morph = (el, attributes = {}) => {
        const toEl = el.cloneNode(false)
        ;[...toEl.attributes].forEach((attribute) => toEl.removeAttribute(attribute.name))
        Object.entries(attributes).forEach(([name, value]) => toEl.setAttribute(name, value))
        hooks.forEach((hook) => hook({ el, toEl }))
        return toEl
      }

      expect(hooks).toHaveLength(1)

      const row = root.querySelector('tbody tr')
      row.dataset.state = 'checked'
      row.dataset.expanded = 'open'

      expect(morph(row).dataset).toMatchObject({ state: 'checked', expanded: 'open' })

      boxes[1].setAttribute('data-tallkit-selection-capped', '')
      boxes[1].disabled = true

      expect(morph(boxes[1]).disabled).toBe(true)
      expect(morph(boxes[0]).disabled).toBe(false)

      // Disabled by the server now: the old cap must not come back and re-enable it later.
      const locked = morph(boxes[1], { disabled: '' })

      expect(locked.disabled).toBe(true)
      expect(locked.hasAttribute('data-tallkit-selection-capped')).toBe(false)

      const header = root.querySelector('thead tr')
      header.dataset.state = 'checked'

      expect(morph(header).dataset.state).toBeUndefined()
    } finally {
      delete window.Livewire
    }
  })

  it('shows the child rows of the open rows only', () => {
    const root = html(`
      <div>
        <table>
          <tbody>
            <tr role="row" data-id="1"><td><button data-role="row-tree"></button></td></tr>
            <tr role="row" data-id="2" data-tallkit-tree-parent="1" hidden><td><button data-role="row-tree"></button></td></tr>
            <tr role="row" data-id="3" data-tallkit-tree-parent="2" hidden><td></td></tr>
            <tr role="row" data-id="4"><td></td></tr>
          </tbody>
        </table>
      </div>
    `)
    const data = table()

    data.$watch = vi.fn()
    mount(data, root)

    const rows = [...root.querySelectorAll('tbody tr')]
    const [first, second] = root.querySelectorAll('[data-role=row-tree]')

    first.click()

    expect(rows.map((row) => row.hidden)).toEqual([false, false, true, false])
    expect(first.getAttribute('aria-expanded')).toBe('true')
    expect(first.getAttribute('aria-controls')).toBe(rows[1].id)

    second.click()

    expect(rows.map((row) => row.hidden)).toEqual([false, false, false, false])

    first.click()

    expect(rows.map((row) => row.hidden)).toEqual([false, true, true, false])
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

describe('table column sorting', () => {
  it('slides the columns only without reduced motion', () => {
    const media = (reduce) => vi.spyOn(window, 'matchMedia').mockReturnValue({ matches: reduce })

    media(false)
    expect(table().columnSortConfig().animation).toBe(150)

    media(true)
    expect(table().columnSortConfig().animation).toBe(0)

    vi.restoreAllMocks()
  })
})
