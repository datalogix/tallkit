// Internal: getDataOptions(el) evaluates the element's data-options as an Alpine expression, `{}` without one.
export function dataOptions() {
  return {
    getDataOptions(el) {
      return window.Alpine.evaluate(el, el.getAttribute('data-options') || '{}')
    }
  }
}
