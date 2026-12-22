// Internal: whether the page is in dark mode now (the dark class on <html>).
export const isDarkMode = () => document.documentElement.classList.contains('dark')

// Internal: calls callback(dark) when the dark class on <html> changes; returns a function that stops watching.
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
