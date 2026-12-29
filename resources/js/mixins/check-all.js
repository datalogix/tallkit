import { dataSelector, queryData, onFormReset, onLivewireCommit, setFieldChecked } from '../utils'

export function checkAll(type, group) {
  return {
    _modelEffect: null,
    all: null,
    _toggling: false,
    _onChange: null,
    _stopCommits: null,

    items() {
      const selector = group
        ? dataSelector(`${type}-group`, group)
        : `${dataSelector(type)}:not(${dataSelector(`${type}-group`)})`

      const scope = group ? document : (this.all?.closest('form') ?? this.all?.closest('[wire\\:id]') ?? document)

      return Array.from(scope.querySelectorAll(selector)).filter(
        (item) => item !== this.all && !item.disabled && !item.closest(dataSelector('check-all'))
      )
    },

    init() {
      this.all = queryData(this.$root, type)

      if (!this.all) return

      this._onChange = (event) => {
        if (event.target === this.all) {
          this.toggleAllItems()
        } else if (!this._toggling && this.items().includes(event.target)) {
          this.updateState()
        }
      }

      document.addEventListener('change', this._onChange)

      this._stopCommits = onLivewireCommit(({ succeed }) => {
        succeed(() => this.$nextTick(() => this.updateState()))
      })

      onFormReset(this.$root, this.all.form, () => this.updateState())

      this.$nextTick(() => {
        this._modelEffect = window.Alpine.effect(() => {
          this.items().forEach((item) => item._x_model?.get())
          this.$nextTick(() => this.updateState())
        })
      })
    },

    destroy() {
      document.removeEventListener('change', this._onChange)
      this._stopCommits?.()
      if (this._modelEffect) window.Alpine.release(this._modelEffect)
    },

    toggleAllItems() {
      const checked = !!this.all?.checked

      this._toggling = true

      try {
        this.items().forEach((item) => setFieldChecked(item, checked))
      } finally {
        this._toggling = false
      }

      this.updateState()
    },

    updateState() {
      if (!this.all) return

      const items = this.items()

      this.all.checked = items.length > 0 && items.every((item) => item.checked)

      if (type === 'checkbox') {
        const checkedCount = items.filter((item) => item.checked).length
        this.all.indeterminate = checkedCount > 0 && checkedCount < items.length
      }
    }
  }
}
