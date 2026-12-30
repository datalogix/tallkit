// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'

const load = async () => {
  vi.resetModules()

  return import('../../../resources/js/utils/script-options')
}

const tag = (attributes) => {
  const script = document.createElement('script')

  for (const [name, value] of Object.entries(attributes)) script.setAttribute(name, value)

  return script
}

afterEach(() => {
  document.head.querySelectorAll('script').forEach((script) => script.remove())
  vi.restoreAllMocks()
})

describe('script options', () => {
  it('reads the options of the package script tag', async () => {
    const { readScriptOptions, scriptOptions } = await load()

    readScriptOptions(
      tag({
        'data-tallkit-load-alpine': 'false',
        'data-tallkit-tooltip-defaults': '{"delay":100}',
        'data-tallkit-timezone': 'America/Sao_Paulo',
        'data-tallkit-locale': 'pt-BR',
        'data-tallkit-decimal-separator': ',',
        'data-tallkit-thousands-separator': ''
      })
    )

    expect(scriptOptions()).toEqual({
      loadAlpine: false,
      tooltip: { delay: 100 },
      timezone: 'America/Sao_Paulo',
      locale: 'pt-BR',
      decimalSeparator: ',',
      thousandsSeparator: ''
    })
  })

  it('has defaults without a tag', async () => {
    const { readScriptOptions } = await load()

    expect(readScriptOptions(null)).toEqual({
      loadAlpine: true,
      tooltip: null,
      timezone: null,
      locale: null,
      decimalSeparator: null,
      thousandsSeparator: null
    })
  })

  it('warns about tooltip defaults that are not JSON', async () => {
    const { readScriptOptions } = await load()
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => {})

    expect(readScriptOptions(tag({ 'data-tallkit-tooltip': '{' })).tooltip).toBeNull()
    expect(warn).toHaveBeenCalled()
  })

  it('reads the tags of the layout once without the package tag', async () => {
    const { scriptOptions } = await load()
    document.head.append(tag({ 'data-other': '' }), tag({ 'data-timezone': 'UTC' }))

    expect(scriptOptions()).toMatchObject({ timezone: 'UTC', decimalSeparator: null, thousandsSeparator: null })

    document.head.append(tag({ 'data-tallkit-timezone': 'Europe/Lisbon' }))

    expect(scriptOptions().timezone).toBe('UTC')
  })

  it('looks each option up on its own tag of the layout', async () => {
    const { scriptOptions } = await load()
    document.head.append(
      tag({ 'data-tallkit-decimal-separator': ',' }),
      tag({ 'data-tallkit-thousands-separator': '.' }),
      tag({ 'data-tallkit-timezone': 'Europe/Lisbon' })
    )

    expect(scriptOptions()).toMatchObject({ timezone: 'Europe/Lisbon', decimalSeparator: ',', thousandsSeparator: '.' })
  })

  it('prefers a prefixed tag of the layout to the legacy timezone name', async () => {
    const { scriptOptions } = await load()
    document.head.append(tag({ 'data-timezone': 'UTC' }), tag({ 'data-tallkit-timezone': 'Europe/Lisbon' }))

    expect(scriptOptions().timezone).toBe('Europe/Lisbon')
  })

  it('still reads the tooltip defaults under the name of an older tag', async () => {
    const { readScriptOptions } = await load()

    expect(readScriptOptions(tag({ 'data-tallkit-tooltip': '{"delay":100}' })).tooltip).toEqual({ delay: 100 })
    expect(
      readScriptOptions(
        tag({ 'data-tallkit-tooltip': '{"delay":100}', 'data-tallkit-tooltip-defaults': '{"delay":5}' })
      ).tooltip
    ).toEqual({ delay: 5 })
  })

  it('still reads the unprefixed alpine and tooltip names of an older tag, after the prefixed ones', async () => {
    const { readScriptOptions } = await load()

    expect(readScriptOptions(tag({ 'data-load-alpine': 'false', 'data-tooltip': '{"delay":100}' }))).toMatchObject({
      loadAlpine: false,
      tooltip: { delay: 100 }
    })
    expect(
      readScriptOptions(
        tag({
          'data-load-alpine': 'false',
          'data-tallkit-load-alpine': 'true',
          'data-tooltip': '{"delay":100}',
          'data-tallkit-tooltip': '{"delay":5}'
        })
      )
    ).toMatchObject({ loadAlpine: true, tooltip: { delay: 5 } })
  })

  it('ignores the unprefixed separators of other scripts', async () => {
    const { readScriptOptions, scriptOptions } = await load()
    document.head.append(tag({ 'data-decimal-separator': ',', 'data-thousands-separator': '.' }))

    expect(scriptOptions()).toMatchObject({ decimalSeparator: null, thousandsSeparator: null })
    expect(readScriptOptions(tag({ 'data-decimal-separator': ',' })).decimalSeparator).toBeNull()
  })

  it('prefers the prefixed names', async () => {
    const { readScriptOptions } = await load()

    expect(readScriptOptions(tag({ 'data-timezone': 'UTC', 'data-tallkit-timezone': 'Europe/Lisbon' })).timezone).toBe(
      'Europe/Lisbon'
    )
  })

  it('reads a tag of the layout when the bundle has no current script', async () => {
    const { readScriptOptions, scriptOptions } = await load()

    expect(readScriptOptions(null).timezone).toBeNull()

    document.head.append(tag({ 'data-tallkit-timezone': 'UTC' }))

    expect(scriptOptions().timezone).toBe('UTC')
  })

  it('takes from a tag of the layout the options the package tag lacks', async () => {
    const { readScriptOptions, scriptOptions } = await load()
    document.head.append(tag({ 'data-timezone': 'UTC', 'data-tallkit-decimal-separator': ',' }))

    readScriptOptions(tag({ 'data-tallkit-load-alpine': 'false', 'data-tallkit-decimal-separator': '.' }))

    expect(scriptOptions()).toMatchObject({
      loadAlpine: false,
      timezone: 'UTC',
      decimalSeparator: '.',
      thousandsSeparator: null
    })
  })
})
