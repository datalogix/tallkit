export function rating({ clearable = false } = {}) {
  return {
    init() {
      if (!clearable) return

      const clear = (input) => {
        input.checked = false
        // Unchecking a radio sends nothing to its binding (wire:model or x-model): set it to null through it.
        // A change event would make the binding read the radios again and bring the old value back.
        if (input._x_model) input._x_model.set(null)
        else input.dispatchEvent(new Event('change', { bubbles: true }))
      }

      // A click on the checked star unchecks it: read before the click, which always checks.
      let wasChecked = false

      this.$root.addEventListener('pointerdown', (event) => {
        wasChecked = !!event.target.closest('label')?.querySelector('input:checked')
      })

      this.$root.addEventListener('keydown', (event) => {
        const input = event.target.closest('input[type=radio]')

        // The arrow keys check a star with a click too.
        wasChecked = false

        if (!input) return

        // Space on a checked radio fires no click.
        const checked =
          event.key === ' ' ? input.checked && input : this.$root.querySelector('input[type=radio]:checked')

        if (event.key !== ' ' && event.key !== 'Delete' && event.key !== 'Backspace') return
        if (!checked) return

        event.preventDefault()
        clear(checked)
      })

      this.$root.addEventListener('click', (event) => {
        const input = event.target.closest('input[type=radio]')

        if (!input || !wasChecked) return

        wasChecked = false
        clear(input)
      })
    }
  }
}
