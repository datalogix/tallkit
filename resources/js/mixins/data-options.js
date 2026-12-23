export function dataOptions() {
  return {
    getDataOptions(el) {
      return window.Alpine.evaluate(el, el.getAttribute('data-options') || '{}')
    }
  }
}
