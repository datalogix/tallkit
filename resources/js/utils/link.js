// Follows a link the way a real click would: a new tab for target="_blank", Livewire.navigate for a wire:navigate
// link of this site, a page load otherwise. For links clicked by script, which a synthetic click does not follow.
export function followLink(el) {
  if (!el?.href) return

  if (el.target === '_blank') {
    window.open(el.href, '_blank', 'noopener')
    return
  }

  if (isNavigateLink(el) && window.Livewire?.navigate && el.origin === window.location.origin) {
    window.Livewire.navigate(el.href)
    return
  }

  window.location.assign(el.href)
}

export function isNavigateLink(el) {
  return Array.from(el?.attributes ?? []).some(
    ({ name }) => name === 'wire:navigate' || name.startsWith('wire:navigate.')
  )
}
