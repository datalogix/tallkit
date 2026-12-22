// tk:rating: with `clearable`, a click on the checked star unchecks it.
export function rating({ clearable = false } = {}) {
  return {
    init() {
      if (!clearable) return

      // A click on the checked star unchecks it: read before the click, which always checks.
      let wasChecked = false

      this.$root.addEventListener('pointerdown', (event) => {
        wasChecked = !!event.target.closest('label')?.querySelector('input:checked')
      })

      this.$root.addEventListener('click', (event) => {
        const input = event.target.closest('input[type=radio]')

        if (!input || !wasChecked) return

        wasChecked = false
        input.checked = false
        // Unchecking a radio sends nothing to its binding (wire:model or x-model): set it to null through it.
        // A change event would make the binding read the radios again and bring the old value back.
        if (input._x_model) input._x_model.set(null)
        else input.dispatchEvent(new Event('change', { bubbles: true }))
      })
    }
  }
}
