import {
  queryData,
  queryAllData,
  bind,
  clamp,
  dataKey,
  getWireModelInfo,
  keepAttributesOnMorph,
  onLivewireMorphed,
  setFieldValue,
  onFormReset,
  toNumber
} from '../utils'

// tk:slider: paints the filled part of the range input from its value, following x-model and wire:model.
export function slider() {
  return {
    input: null,
    value: null,

    init() {
      this.input = queryData(this.$root, 'control')
      this.$nextTick(() => this.updateRange())

      if (this.$wire) {
        const prop = getWireModelInfo(this.input)

        if (prop) {
          this.$wire.$watch(prop.name, () => this.updateRange())
        }
      }

      this._stopMorphHooks = [
        keepAttributesOnMorph((el) => el === this.input, ['style', 'data-low', 'aria-valuetext']),
        keepAttributesOnMorph(
          (el) =>
            this.$root.contains(el) &&
            (el.hasAttribute(dataKey('slider-ticks')) || el.hasAttribute(dataKey('slider-tick'))),
          ['style', 'data-positioned']
        ),
        onLivewireMorphed(({ el }) => {
          if (el?.contains?.(this.$root)) this.$nextTick(() => this.updateRange())
        })
      ]

      onFormReset(this.$root, this.input.form, () => this.updateRange())

      bind(this.input, {
        ['@input']: () => this.updateRange(),
        ['@keydown']: (e) => {
          if (
            this.isReadonly() &&
            ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'PageUp', 'PageDown'].includes(e.key)
          )
            e.preventDefault()
        },
        ['@pointerdown']: (e) => {
          if (this.isReadonly()) e.preventDefault()
        }
      })

      bind(queryData(this.$root, 'slider-ticks'), {
        ['@click']: (e) => {
          const ticks = queryAllData(this.$root, 'slider-tick')
          const clickX = e.clientX

          let closestTick = null
          let minDistance = Infinity

          ticks.forEach((tick) => {
            const rect = tick.getBoundingClientRect()
            const centerX = rect.left + rect.width / 2
            const distance = Math.abs(clickX - centerX)

            if (distance < minDistance) {
              minDistance = distance
              closestTick = tick
            }
          })

          if (closestTick) {
            const value = toNumber(closestTick.getAttribute('data-value')) ?? toNumber(closestTick.textContent)

            if (value !== null) this.setValue(value)
          }
        }
      })
    },

    destroy() {
      this._stopMorphHooks?.forEach((off) => off())
    },

    isReadonly() {
      return this.input.hasAttribute('readonly')
    },

    setValue(value) {
      if (this.input.disabled || this.isReadonly()) return
      if (String(value) === this.input.value) return

      setFieldValue(this.input, value)
    },

    updateRange() {
      const min = toNumber(this.input.min, 0)
      const max = toNumber(this.input.max, 100)
      const val = toNumber(this.input.value, min)
      const p = max === min ? 0 : ((val - min) * 100) / (max - min)

      this.value = this.input.value

      if (this.input.id) {
        queryAllData(document, 'slider-value', this.input.id).forEach((el) => {
          el.textContent = this.input.value
        })
      }

      this.input.style.setProperty('--range-percent', `${p}%`)
      this.input.toggleAttribute('data-low', p < 50)

      this.updateTicks(min, max, val)
    },

    updateTicks(min, max, val) {
      const ticks = queryAllData(this.$root, 'slider-tick')
      const values = ticks.map((tick) => toNumber(tick.getAttribute('data-value')) ?? toNumber(tick.textContent))
      const byValue = values.every((value) => value !== null)

      ticks.forEach((tick, index) => {
        const percent = byValue
          ? max === min
            ? 0
            : ((values[index] - min) * 100) / (max - min)
          : ticks.length > 1
            ? (index * 100) / (ticks.length - 1)
            : 0

        tick.style.setProperty('--tallkit-tick-percent', `${clamp(percent, 0, 100)}%`)
      })

      queryData(this.$root, 'slider-ticks')?.toggleAttribute('data-positioned', ticks.length > 0)

      const text = ticks[values.indexOf(val)]?.textContent.trim()

      if (text && text !== String(this.input.value)) {
        this.input.setAttribute('aria-valuetext', text)
      } else {
        this.input.removeAttribute('aria-valuetext')
      }
    }
  }
}
