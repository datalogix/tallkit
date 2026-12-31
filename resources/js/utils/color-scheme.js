export const isDarkMode = () => document.documentElement.classList.contains('dark')

// Inside a scheme panel the page's mode may not apply: the stylesheet sets --tallkit-dark where it is read.
export function isDarkAt(el) {
  const value = el ? getComputedStyle(el).getPropertyValue('--tallkit-dark').trim() : ''

  return value === '' ? isDarkMode() : value === '1'
}

export function onColorSchemeChange(callback) {
  let dark = isDarkMode()

  const observer = new MutationObserver(() => {
    if (isDarkMode() === dark) return

    dark = isDarkMode()
    callback(dark)
  })

  observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })

  return () => observer.disconnect()
}
