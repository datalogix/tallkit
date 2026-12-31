// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest'
import { highlightjs } from '../../../resources/js/components/highlightjs'
import { prettyPrintJson } from '../../../resources/js/components/pretty-print-json'
import { html, mount } from '../alpine'

afterEach(() => {
  delete window.hljs
  delete window.prettyPrintJson
  document.head.innerHTML = ''
  document.body.innerHTML = ''
})

describe('highlightjs', () => {
  it('shows the code the server rendered until the library loads, then highlights it', async () => {
    const root = html('<div data-silent><pre><code>&lt;b&gt;x&lt;/b&gt;</code></pre></div>')

    window.hljs = { highlight: (code, { language }) => ({ value: `<span>${language}:${code}</span>` }) }

    const data = mount(highlightjs({ language: 'html' }), root)

    expect(data.render()).toBe('&lt;b&gt;x&lt;/b&gt;')

    await vi.waitFor(() => expect(data.isCompleted()).toBe(true))

    expect(data.render()).toBe('<span>html:<b>x</b></span>')
  })

  it('keeps the plain code when the library cannot be loaded', async () => {
    const root = html('<div data-silent><pre><code>a &lt; b</code></pre></div>')
    const data = mount(highlightjs(), root)

    await vi.waitFor(() => expect(data.isError()).toBe(true))

    expect(data.render()).toBe('a &lt; b')
  })
})

describe('prettyPrintJson', () => {
  it('shows the data the server rendered until the library loads, then colors it', async () => {
    const root = html('<div data-silent><pre>{"a": "&lt;b&gt;"}</pre></div>')

    window.prettyPrintJson = { toHtml: (data) => `<span>${Object.keys(data)}</span>` }

    const data = mount(prettyPrintJson(), root)

    expect(data.render()).toBe('{&quot;a&quot;: &quot;&lt;b&gt;&quot;}')

    await vi.waitFor(() => expect(data.isCompleted()).toBe(true))

    expect(data.render()).toBe('<span>a</span>')
    expect(data.render({ b: 1 })).toBe('<span>b</span>')

    data.destroy()
  })
})

describe('prettyPrintJson color scheme', () => {
  // code.css sets --tallkit-dark on the block through the dark variant, which follows the panels.
  it('takes dark mode from what the stylesheet says of the block, not from the page', () => {
    const block = html('<div data-silent style="--tallkit-dark: 1"><pre>{}</pre></div>')

    window.prettyPrintJson = { toHtml: () => '' }

    const data = mount(prettyPrintJson(), block)

    expect(block.classList.contains('dark-mode')).toBe(true)

    data.destroy()
  })

  it('follows the page when no stylesheet tells otherwise, and its changes', async () => {
    const block = html('<div data-silent><pre>{}</pre></div>')

    window.prettyPrintJson = { toHtml: () => '' }

    const data = mount(prettyPrintJson(), block)

    expect(block.classList.contains('dark-mode')).toBe(false)

    document.documentElement.classList.add('dark')
    await vi.waitFor(() => expect(block.classList.contains('dark-mode')).toBe(true))

    document.documentElement.classList.remove('dark')
    data.destroy()
  })
})
