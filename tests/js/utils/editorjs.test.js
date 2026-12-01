import { describe, expect, it } from 'vitest'
import { sanitizeEditorjsData } from '../../../resources/js/utils/editorjs'

const sanitize = (html) => html.replace(/ on\w+="[^"]*"/g, '')
const blocks = (...items) => sanitizeEditorjsData({ time: 1, blocks: items }, sanitize).blocks

describe('sanitizeEditorjsData', () => {
  it('passes block strings through sanitize and keeps the rest of the data', () => {
    const data = sanitizeEditorjsData(
      {
        time: 1,
        version: '2',
        blocks: [{ id: 'a', type: 'paragraph', data: { text: '<img src="x" onerror="alert(1)">' } }]
      },
      sanitize
    )

    expect(data).toEqual({
      time: 1,
      version: '2',
      blocks: [{ id: 'a', type: 'paragraph', data: { text: '<img src="x">' } }]
    })
  })

  it('sanitizes nested list items and table cells', () => {
    expect(
      blocks(
        {
          type: 'list',
          data: {
            style: 'unordered',
            items: [
              { content: '<b onclick="x">a</b>', meta: {}, items: [{ content: '<i onclick="x">b</i>', items: [] }] }
            ]
          }
        },
        { type: 'table', data: { withHeadings: true, content: [['<a href="#" onmouseover="x">c</a>', 1]] } }
      )
    ).toEqual([
      {
        type: 'list',
        data: {
          style: 'unordered',
          items: [{ content: '<b>a</b>', meta: {}, items: [{ content: '<i>b</i>', items: [] }] }]
        }
      },
      { type: 'table', data: { withHeadings: true, content: [['<a href="#">c</a>', 1]] } }
    ])
  })

  it('keeps code and raw blocks untouched', () => {
    const code = { type: 'code', data: { code: '<script onload="x">alert(1)</script>' } }
    const raw = { type: 'raw', data: { html: '<div onclick="x"></div>' } }

    expect(blocks(code, raw)).toEqual([code, raw])
  })

  it('drops embeds whose embed url is not http(s)', () => {
    expect(
      blocks({
        type: 'embed',
        data: { service: 'youtube', source: 'javascript:alert(1)', embed: 'javascript:alert(1)' }
      })
    ).toEqual([])
  })

  it('keeps an embed only on the host of its service when the services are known', () => {
    const services = { youtube: { embedUrl: 'https://www.youtube.com/embed/<%= remote_id %>' } }
    const embed = (service, url) => ({ type: 'embed', data: { service, embed: url } })

    expect(
      sanitizeEditorjsData(
        {
          blocks: [
            embed('youtube', 'https://www.youtube.com/embed/a'),
            embed('youtube', 'https://evil.example/login'),
            embed('unknown', 'https://www.youtube.com/embed/a')
          ]
        },
        (html) => html,
        services
      ).blocks
    ).toEqual([embed('youtube', 'https://www.youtube.com/embed/a')])
  })

  it('keeps http(s) embeds and empties other url fields', () => {
    expect(
      blocks(
        {
          type: 'embed',
          data: { service: 'youtube', source: 'javascript:x', embed: 'https://www.youtube.com/embed/a?x=1&y=2' }
        },
        { type: 'simpleImage', data: { url: 'javascript:alert(1)', caption: '' } },
        { type: 'simpleImage', data: { url: 'data:image/png;base64,AA', caption: '' } },
        { type: 'custom', data: { imageUrl: 'HTTPS://example.com/a.png?a=1&b=2' } }
      )
    ).toEqual([
      { type: 'embed', data: { service: 'youtube', source: '', embed: 'https://www.youtube.com/embed/a?x=1&y=2' } },
      { type: 'simpleImage', data: { url: '', caption: '' } },
      { type: 'simpleImage', data: { url: 'data:image/png;base64,AA', caption: '' } },
      { type: 'custom', data: { imageUrl: 'HTTPS://example.com/a.png?a=1&b=2' } }
    ])
  })
})
