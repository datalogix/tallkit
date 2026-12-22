import {
  dataKey,
  queryData,
  getWireModelInfo,
  setFieldValue,
  hasBlurModel,
  blurOnFocusLeave,
  onFormReset
} from '../utils'

// Internal: the toolbar groups of the editors, in the order they show.
export const EDITOR_GROUP_ORDER = [
  'text',
  'heading',
  'color',
  'size',
  'script',
  'align',
  'link',
  'list',
  'media',
  'table',
  'quote',
  'code'
]

// Internal: the groups named in a toolbar string, in groupOrder; null when blank (the editor's default), [] for
// "none", all for "full". Unknown names are warned about.
export function parseToolbar(toolbar, groupOrder) {
  const tokens = (toolbar ?? '').trim().split(/\s+/).filter(Boolean)

  if (!tokens.length) {
    return null
  }

  if (tokens.includes('none')) {
    return []
  }

  tokens
    .filter((token) => token !== 'full' && !groupOrder.includes(token))
    .forEach((token) => console.warn(`[tallkit] Unknown editor toolbar group "${token}"`))

  if (tokens.includes('full')) {
    return groupOrder
  }

  return groupOrder.filter((group) => tokens.includes(group))
}

// Internal: keeps an editor and its field's input in step, with wire:model, x-model and form reset.
export function editorField() {
  return {
    input: null,
    _lastSynced: null,

    initField() {
      this.input = queryData(this.$root, 'control')

      if (hasBlurModel(this.input)) blurOnFocusLeave(this.$root, this.input)

      const prop = getWireModelInfo(this.input)

      if (!prop)
        onFormReset(this.$root, this.input?.form, () => {
          if (this.isCompleted()) this.applyExternalValue(this.input.value)
        })

      if (this.$wire && prop) {
        this.$wire.$watch(prop.name, (value) => {
          if (value === this._lastSynced || !this.isCompleted()) return
          this.applyExternalValue(value)
        })

        return
      }

      this.$nextTick(() => {
        const model = this.input?._x_model

        if (!model) return

        this._modelEffect = window.Alpine.effect(() => {
          const value = model.get()

          if (value !== this._lastSynced && this.isCompleted()) this.applyExternalValue(value)
        })
      })
    },

    sync(value) {
      this._lastSynced = value
      setFieldValue(this.input, value)
    },

    lockState() {
      if (this.input?.matches(':disabled')) return 'disabled'
      if (this.input?.readOnly) return 'readonly'

      return null
    },

    followLockState(apply, toolbar = () => null) {
      const update = () => {
        const state = this.lockState()

        apply(state !== null)
        toolbar()?.toggleAttribute('inert', state !== null)

        if (state) {
          this.$root.setAttribute(dataKey('editor-state'), state)
        } else {
          this.$root.removeAttribute(dataKey('editor-state'))
        }
      }

      update()

      this._lockObserver?.disconnect()
      this._lockObserver = new MutationObserver(update)
      this._lockObserver.observe(this.input, { attributes: true, attributeFilter: ['disabled', 'readonly'] })
    },

    stopFollowingField() {
      this._lockObserver?.disconnect()
      this._lockObserver = null
      this._ariaObserver?.disconnect()
      this._ariaObserver = null

      if (this._modelEffect) window.Alpine.release(this._modelEffect)
      this._modelEffect = null
    },

    followFieldAria(target) {
      const copy = () => {
        const el = target()

        if (!el) return

        ;['aria-describedby', 'aria-invalid'].forEach((name) => {
          const value = this.input.getAttribute(name)

          if (value === null) {
            el.removeAttribute(name)
          } else if (el.getAttribute(name) !== value) {
            el.setAttribute(name, value)
          }
        })
      }

      copy()

      this._ariaObserver?.disconnect()
      this._ariaObserver = new MutationObserver(copy)
      this._ariaObserver.observe(this.input, {
        attributes: true,
        attributeFilter: ['aria-describedby', 'aria-invalid']
      })
    }
  }
}
