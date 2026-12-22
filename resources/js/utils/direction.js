// Internal: whether el (the page by default) is laid out right to left, by its dir or its computed direction.
export function isRtl(el = document.documentElement) {
  return el.dir === 'rtl' || getComputedStyle(el).direction === 'rtl'
}
