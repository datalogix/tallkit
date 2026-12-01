import { describe, expect, it, vi } from 'vitest'
import { EDITOR_GROUP_ORDER, parseToolbar } from '../../../resources/js/mixins/editor'

describe('parseToolbar', () => {
  it('returns null without a toolbar', () => {
    expect(parseToolbar('', EDITOR_GROUP_ORDER)).toBeNull()
    expect(parseToolbar(null, EDITOR_GROUP_ORDER)).toBeNull()
  })

  it('returns no groups for none', () => {
    expect(parseToolbar('text none', EDITOR_GROUP_ORDER)).toEqual([])
  })

  it('returns every group for full', () => {
    expect(parseToolbar('full', EDITOR_GROUP_ORDER)).toBe(EDITOR_GROUP_ORDER)
  })

  it('keeps the order of the groups, not of the tokens', () => {
    expect(parseToolbar('  link   text heading ', EDITOR_GROUP_ORDER)).toEqual(['text', 'heading', 'link'])
  })

  it('warns about unknown groups and drops them', () => {
    const warn = vi.spyOn(console, 'warn').mockImplementation(() => {})

    expect(parseToolbar('text emoji', EDITOR_GROUP_ORDER)).toEqual(['text'])
    expect(warn).toHaveBeenCalledWith('[tallkit] Unknown editor toolbar group "emoji"')

    warn.mockRestore()
  })
})
