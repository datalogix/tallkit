import {
  queryData,
  wireModel,
  modelModifiers,
  setFieldValue,
  hasBlurModel,
  blurOnFocusLeave,
  emit,
  onFormReset,
  requireValue
} from '../utils'

export function bindableField({
  key,
  property = 'value',
  serialize = function () {
    return this[property] ?? null
  },
  deserialize = function (raw) {
    return raw || null
  },
  toWire = null
} = {}) {
  return {
    field: null,

    dispatchPicked(value) {
      emit(this.field ?? this.$root, 'picked', { value })
    },

    init() {
      this.field = queryData(this.$root, key)

      if (!this.field) {
        return
      }

      const required = requireValue(this.$root, this.field)
      const syncRequired = () => required?.(String(serialize.call(this) ?? '') === '')

      const prop = this.$wire ? wireModel(this.field) : null
      const modifiers = modelModifiers(prop?.modifier)

      if (prop) {
        this[property] = deserialize.call(this, this.$wire.get(prop.name) ?? null)

        this.$wire.$watch(prop.name, (value) => {
          this[property] = deserialize.call(this, value ?? null)
        })
      }

      if (!prop && [null, undefined, ''].includes(this[property]) && this.field.value !== '') {
        this[property] = deserialize.call(this, this.field.value)
      }

      if (!prop) {
        this.$nextTick(() => {
          const model = this.field._x_model
          if (!model) return

          let last

          const effect = window.Alpine.effect(() => {
            const value = model.get()
            const key = JSON.stringify(value ?? null)
            if (key === last) return
            last = key

            const next = deserialize.call(this, value ?? null)

            if (JSON.stringify(next) !== JSON.stringify(this[property] ?? null)) this[property] = next
          })

          window.Alpine.onElRemoved(this.$root, () => window.Alpine.release(effect))
        })
      }

      if (!prop && this.field.form) {
        let initial = null

        this.$nextTick(() => {
          initial = JSON.stringify(this[property] ?? null)
        })

        onFormReset(this.$root, this.field.form, () => {
          if (initial !== null) this[property] = deserialize.call(this, JSON.parse(initial))
        })
      }

      if (hasBlurModel(this.field)) {
        blurOnFocusLeave(
          this.$root,
          this.field,
          prop && toWire
            ? () => {
                if (modifiers.live) this.$wire.$commit()
              }
            : undefined
        )
      }

      this.$nextTick(syncRequired)

      this.$watch(property, () => {
        syncRequired()

        if (prop && toWire) {
          const next = toWire.call(this)

          if (JSON.stringify(next) === JSON.stringify(this.$wire.get(prop.name) ?? null)) return

          this.$wire.set(prop.name, next, modifiers.lazy || (modifiers.live && modifiers.commitOn !== 'blur'))

          return
        }

        const value = serialize.call(this)

        if (prop && String(value ?? '') === String(this.$wire.get(prop.name) ?? '')) {
          this.field.value = value?.toString() ?? ''
          return
        }

        setFieldValue(this.field, value)

        if (!prop && this.field._x_model) this.field._x_model.set(toWire ? toWire.call(this) : value)
      })
    }
  }
}
