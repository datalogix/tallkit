import {
  announce,
  format,
  dataKey,
  dataSelector,
  onElementMorph,
  queryData,
  queryAllData,
  eventName,
  bind,
  formatFileSize,
  formatUploadSize,
  fileType,
  randomId,
  findInField,
  isRendered,
  onLivewireCommit,
  onFormReset,
  isRtl
} from '../utils'

const PREVIEWABLE_TYPES = ['image', 'video', 'audio', 'pdf']
const UPLOAD_ACTIONS = ['_startUpload', '_finishUpload', '_uploadErrored']

// A form is not sent while a file in it is still uploading: its value isn't there yet.
const uploadingForms = new WeakMap()
let guardingUploads = false

function guardUploads() {
  if (guardingUploads) return

  guardingUploads = true

  // Before the form's own listeners (wire:submit): the submit is stopped, not only its default.
  document.addEventListener(
    'submit',
    (event) => {
      if (!uploadingForms.get(event.target)?.size) return

      event.preventDefault()
      event.stopImmediatePropagation()
    },
    true
  )
}

// The form's submit buttons show their loading state until the uploads end, through Livewire updates too.
function setUploading(form, owner, active) {
  const owners = uploadingForms.get(form) ?? new Set()

  uploadingForms.set(form, owners)
  active ? owners.add(owner) : owners.delete(owner)

  const busy = owners.size > 0
  const mark = dataKey('uploading')

  for (const button of form.elements) {
    if (!button.matches(`button[type=submit]${dataSelector('button-loading')}`)) continue

    if (busy && !button.disabled) {
      button.disabled = true
      button.setAttribute(mark, '')
      button._tallkitUploading = onElementMorph(button, ({ toEl }) => {
        toEl.setAttribute('disabled', '')
        toEl.setAttribute(mark, '')
      })
    } else if (!busy && button.hasAttribute(mark)) {
      button.disabled = false
      button.removeAttribute(mark)
      button._tallkitUploading?.()
      delete button._tallkitUploading
    }
  }
}

const draggingFiles = (event) => !!event?.dataTransfer?.types?.includes('Files')

function droppedFiles(event) {
  const items = Array.from(event.dataTransfer?.items ?? []).filter((item) => item.kind === 'file')

  if (!items.length) return Array.from(event.dataTransfer?.files ?? [])

  return items
    .filter((item) => !item.webkitGetAsEntry?.()?.isDirectory)
    .map((item) => item.getAsFile())
    .filter(Boolean)
}

export function upload({
  wireModel = false,
  multiple = false,
  droppable = true,
  maxSize = null,
  maxSizes = {},
  maxFiles = null,
  sortable = false,
  invalid = false,
  files = [],
  tooLargeMessage = 'The file may not be larger than :size.',
  invalidTypeMessage = 'This file type is not allowed.',
  tooManyFilesMessage = 'Too many files selected.',
  uploadFailedMessage = 'The file could not be uploaded.',
  movedMessage = 'Moved to position :position of :total.',
  addedMessage = ':name added.',
  removedMessage = ':name removed.',
  sortHint = 'Drag, or press Alt and an arrow key, to move it.',
  sortHintId = null,
  previewName = null,
  fileTypes = {}
} = {}) {
  const fromServer = (file) => ({
    id: file.id ?? randomId('upload-file'),
    raw: null,
    name: file.name ?? '',
    size: file.size ?? 0,
    url: file.url ?? null,
    value: file.value ?? null,
    type: file.type ?? 'unknown',
    status: file.status ?? 'done',
    progress: file.progress ?? 100,
    error: null,
    clientError: false,
    tmpFilename: file.tmpFilename ?? null,
    previewLoaded: false,
    previewFailed: false
  })

  return {
    dragOver: false,
    dragIndex: null,
    dragOverIndex: null,
    sortable,
    previewId: null,
    sortHint,
    sortHintId,

    files: files.map(fromServer),

    queue: [],
    batchIds: [],
    activeId: null,

    needsValueSync: false,
    _root: null,
    _stopCommits: null,
    _stopActions: null,
    _failedId: null,
    _requiredEffect: null,
    _uploadingEffect: null,
    _releaseForm: null,

    wired() {
      return !!(this.$wire && wireModel)
    },

    multiple() {
      return this.$refs.fileInput?.multiple ?? multiple
    },

    accept() {
      return this.$refs.fileInput?.accept || null
    },

    activeFiles() {
      return this.files.filter((file) => file.status === 'uploading' || file.status === 'queued')
    },

    hasPendingUploads() {
      return this.activeFiles().length > 0
    },

    aggregateProgress() {
      if (!this.batchIds.length) return 100

      const total = this.batchIds.reduce((sum, id) => {
        const file = this.find(id)

        if (!file || file.status === 'done' || file.status === 'error' || file.status === 'cancelled') {
          return sum + 100
        }

        return sum + file.progress
      }, 0)

      return Math.round(total / this.batchIds.length)
    },

    hasFiles() {
      return this.files.some((file) => file.status !== 'error' && file.status !== 'cancelled')
    },

    hasError() {
      return this.files.some((file) => file.status === 'error')
    },

    isInvalid() {
      return invalid || this.hasError()
    },

    previewFile() {
      return this.find(this.previewId)
    },

    init() {
      this._root = this.$root

      bind(this.$refs.fileInput, {
        ['@change'](e) {
          const target = e.target
          const picked = Array.from(target.files ?? [])

          if (this.wired()) target.value = ''

          this.addFiles(picked)
        }
      })

      const input = this.$refs.fileInput

      // Livewire clears the input after each upload and kept files are never in it: the files shown satisfy required,
      // once uploaded.
      if (input?.required) {
        this._requiredEffect = window.Alpine.effect(() => {
          input.required = !this.files.some((file) => file.status === 'done')
        })
      }

      if (input?.form) {
        const form = input.form

        guardUploads()
        this._uploadingEffect = window.Alpine.effect(() => setUploading(form, this._root, this.hasPendingUploads()))
        this._releaseForm = () => setUploading(form, this._root, false)
      }

      if (this.wired()) {
        this._stopCommits = onLivewireCommit(({ component, succeed }) => {
          if (!component?.el?.contains(this.$root)) return

          succeed(() => this.$nextTick(() => this.syncFromServer()))
        })

        // Offline, Livewire can't tell the server an upload failed, and never ends it: the file would look uploaded.
        this._stopActions = window.Livewire?.interceptAction?.(({ action, onError, onFailure }) => {
          if (action.component?.id !== this.$wire.$id || !UPLOAD_ACTIONS.includes(action.name)) return
          if (action.params?.[0] !== wireModel) return

          const fail = () => this.failUpload(this.activeId)

          onFailure(fail)
          onError(fail)
        })
      }

      if (!this.wired() && this.$refs.fileInput?.form) {
        const initial = this.files.map((file) => ({ ...file }))

        onFormReset(this.$root, this.$refs.fileInput.form, () => {
          this.files.forEach((file) => this.revoke(file))
          this.queue = []
          this.batchIds = []
          this.activeId = null
          this.previewId = null
          this.files = initial.map((file) => ({ ...file }))
          this.syncInput()
        })
      }

      if (!droppable) return

      bind(queryData(this.$root, 'upload-dropzone'), {
        ['@dragover.prevent'](e) {
          if (this.dragIndex !== null || !draggingFiles(e) || this.$refs.fileInput?.matches(':disabled')) return

          this.dragOver = true
        },

        ['@dragleave.prevent'](e) {
          if (e.currentTarget && e.currentTarget.contains(e.relatedTarget)) return

          this.dragOver = false
        },

        ['@drop.prevent'](e) {
          this.dragOver = false
          this.addFiles(droppedFiles(e))
        }
      })
    },

    destroy() {
      this.files.forEach((file) => this.revoke(file))
      this._stopCommits?.()
      this._stopActions?.()
      if (this._requiredEffect) window.Alpine.release(this._requiredEffect)
      if (this._uploadingEffect) window.Alpine.release(this._uploadingEffect)
      this._releaseForm?.()
    },

    syncInput() {
      if (this.wired() || !this.$refs.fileInput) return

      try {
        const transfer = new DataTransfer()

        this.files.filter((file) => file.raw && file.status !== 'error').forEach((file) => transfer.items.add(file.raw))

        this.$refs.fileInput.files = transfer.files
      } catch {}
    },

    syncFromServer() {
      if (!this.wired() || this.activeId || this.hasPendingUploads()) return

      const server = [].concat(this.$wire.get(wireModel) ?? []).filter((value) => value !== null && value !== '')
      const shown = this.files.filter((file) => file.status === 'done')
      const holds = (file, value) =>
        (file.value !== null && file.value === value) ||
        (!!file.tmpFilename && typeof value === 'string' && value.endsWith(`:${file.tmpFilename}`))

      if (server.length === shown.length && server.every((value) => shown.some((file) => holds(file, value)))) return

      let state = this._root.nextElementSibling

      while (state && !state.matches(dataSelector('upload-state'))) state = state.nextElementSibling

      if (!state) return

      try {
        const described = JSON.parse(state.textContent || '[]')

        const next = described.map((file) => {
          const entry = fromServer(file)
          const before = entry.tmpFilename && this.files.find((shown) => shown.tmpFilename === entry.tmpFilename)

          if (before && !entry.url && before.url) {
            entry.url = before.url
            entry.raw = before.raw
            before.url = null
          }

          return entry
        })

        this.files.forEach((file) => this.revoke(file))
        this.files = next
      } catch {}
    },

    selectFile() {
      this.$refs.fileInput.click()
    },

    viewFile(id) {
      this.previewId = id

      if (!this.previewFile()) {
        this.previewId = null
        return
      }

      if (previewName && PREVIEWABLE_TYPES.includes(this.previewFile().type) && !this.previewFile().previewFailed) {
        this.$dispatch(eventName('modal-show'), { name: previewName })
        return
      }

      this.openFile()
    },

    openFile() {
      const url = this.previewFile()?.url

      if (!url) {
        return
      }

      window.open(url, '_blank', 'noopener')
    },

    addFiles(fileList) {
      if (!fileList?.length || this.$refs.fileInput?.matches(':disabled')) return

      if (!this.multiple()) {
        const error = this.validate(fileList[0])

        if (error) {
          this.files = this.files.filter((file) => !file.clientError)
          this.files.push(this.createFileEntry(fileList[0], error))
          this.syncInput()
          this.syncFieldError()
          return
        }

        if (this.activeId) {
          this.cancelUpload(this.activeId)
        }

        this.files.forEach((file) => {
          this.revoke(file)
          this.detachFromWire(file)
        })
        this.files = []
        this.queue = []
      }

      const incoming = Array.from(fileList)

      const kept = this.files.filter((file) => file.status !== 'error' && file.status !== 'cancelled').length
      const remaining = this.multiple() ? (maxFiles ? Math.max(maxFiles - kept, 0) : Infinity) : 1

      const accepted = incoming.slice(0, remaining)
      const rejected = this.multiple() && maxFiles ? incoming.slice(remaining) : []

      if (!this.activeId && !this.queue.length) {
        this.batchIds = []
      }

      accepted.forEach((raw) => {
        const entry = this.createFileEntry(raw)

        this.files.push(entry)

        if (!entry.error) {
          this.queue.push(entry.id)
          this.batchIds.push(entry.id)
          announce(format(addedMessage, { name: entry.name }))
        }
      })

      rejected.forEach((raw) => this.files.push(this.createFileEntry(raw, tooManyFilesMessage)))

      this.processQueue()
      this.syncInput()
      this.syncFieldError()
    },

    createFileEntry(raw, error = this.validate(raw)) {
      const type = fileType(raw.name, raw.type, fileTypes)
      const previewable = PREVIEWABLE_TYPES.includes(type)
      const url = previewable && !error ? URL.createObjectURL(raw) : null

      return {
        id: randomId('upload-file'),
        raw,
        name: raw.name,
        size: raw.size,
        url,
        value: null,
        type,
        status: error ? 'error' : 'queued',
        progress: 0,
        error,
        clientError: !!error,
        tmpFilename: null,
        previewLoaded: false,
        previewFailed: false
      }
    },

    validate(file) {
      const kind = fileType(file.name, file.type, fileTypes)
      const limit = maxSizes[kind] ?? maxSizes.default ?? maxSize

      if (limit && file.size > limit * 1024) {
        return format(tooLargeMessage, { size: formatUploadSize(limit) })
      }

      if (this.accept() && !this.matchesAccept(file, this.accept())) {
        return invalidTypeMessage
      }

      return null
    },

    matchesAccept(file, accept) {
      const type = file.type.toLowerCase()

      return accept.split(',').some((rule) => {
        rule = rule.trim().toLowerCase()

        if (!rule) return false
        if (rule === '*/*') return true
        if (rule.startsWith('.')) return file.name.toLowerCase().endsWith(rule)
        if (rule.endsWith('/*')) return type.startsWith(rule.slice(0, -1))

        return type === rule
      })
    },

    processQueue() {
      if (this.activeId || !this.queue.length) {
        return
      }

      const entry = this.find(this.queue.shift())

      if (!entry) {
        this.processQueue()
        return
      }

      this.activeId = entry.id
      entry.status = 'uploading'

      if (!this.wired()) {
        entry.status = 'done'
        entry.progress = 100
        this.activeId = null
        this.$nextTick(() => this.processQueue())
        return
      }

      if (this.multiple() && !Array.isArray(this.$wire.get(wireModel))) {
        this.$wire.set(wireModel, [], false)
      }

      this.$wire.upload(
        wireModel,
        entry.raw,
        (tmpFilename) => {
          this.keepFocus(entry.id)
          entry.status = 'done'
          entry.progress = 100
          entry.tmpFilename = tmpFilename
          this.activeId = null
          this.processQueue()
          this.syncValues()
        },
        (message) => {
          this.keepFocus(entry.id)
          entry.status = 'error'
          entry.error = message || uploadFailedMessage
          this.activeId = null
          this.processQueue()
          this.syncValues()

          this.$nextTick(() => {
            const rendered = findInField(this._root, 'error')?.textContent?.trim()

            if (rendered) entry.error = rendered
          })
        },
        (e) => {
          entry.progress = e.detail.progress
        },
        () => {
          const failed = this._failedId === entry.id

          this.keepFocus(entry.id)
          this._failedId = null
          entry.status = failed ? 'error' : 'cancelled'
          if (failed) entry.error = uploadFailedMessage
          this.activeId = null
          this.processQueue()
          this.syncValues()
        }
      )
    },

    canRetry(file) {
      return !!file.raw && (file.status === 'cancelled' || (file.status === 'error' && !file.clientError))
    },

    retryUpload(id) {
      const entry = this.find(id)
      if (!entry || !this.canRetry(entry)) return

      const kept = this.files.filter(
        (file) => file !== entry && file.status !== 'error' && file.status !== 'cancelled'
      ).length

      if (this.multiple() && maxFiles && kept >= maxFiles) {
        entry.status = 'error'
        entry.error = tooManyFilesMessage
        entry.clientError = true
        return
      }

      entry.status = 'queued'
      entry.error = null
      entry.progress = 0
      this.queue.unshift(entry.id)

      if (!this.batchIds.includes(entry.id)) this.batchIds.push(entry.id)

      this.processQueue()
      this.syncInput()
      this.syncFieldError()
    },

    failUpload(id) {
      if (id === null || this.find(id)?.status !== 'uploading') return

      this._failedId = id
      this.$wire.cancelUpload(wireModel)
    },

    cancelUpload(id) {
      if (id !== this.activeId || !this.wired()) return

      this.$wire.cancelUpload(wireModel)

      setTimeout(() => {
        if (this.activeId === id) {
          this.activeId = null
          this.processQueue()
        }
      }, 3000)
    },

    removeFile(id) {
      const index = this.files.findIndex((file) => file.id === id)
      if (index === -1) return

      const entry = this.files[index]

      if (entry.id === this.activeId) {
        this.cancelUpload(id)
      } else {
        this.queue = this.queue.filter((queuedId) => queuedId !== id)
      }

      const hadFocus = this._root.contains(document.activeElement)

      this.revoke(entry)
      this.files.splice(index, 1)

      this.detachFromWire(entry)
      this.syncInput()
      this.syncFieldError()

      announce(format(removedMessage, { name: entry.name }))

      if (hadFocus) {
        this.$nextTick(() => {
          const items = queryAllData(this._root, 'upload-item')

          this.focusIn(items[index] ?? items[index - 1])
        })
      }
    },

    keepFocus(id) {
      const item = queryData(this._root, 'upload-item', id) ?? this._root

      if (!item.contains(document.activeElement)) return

      this.$nextTick(() => {
        if (!item.contains(document.activeElement) || !isRendered(document.activeElement)) this.focusIn(item)
      })
    },

    focusIn(item) {
      const button = Array.from(item?.querySelectorAll('button') ?? []).find((el) => isRendered(el) && !el.disabled)

      ;(button ?? this.$refs.fileInput)?.focus()
    },

    detachFromWire(entry) {
      if (!this.wired()) return

      if (entry.tmpFilename) {
        const first = [].concat(this.$wire.get(wireModel) ?? [])[0]

        if (!this.multiple() || (typeof first === 'string' && first.startsWith('livewire-file:'))) {
          this.$wire.removeUpload(wireModel, entry.tmpFilename)
          return
        }

        this.needsValueSync = true
        this.syncValues()
        return
      }

      if (entry.value === null) return

      if (!this.multiple()) {
        this.$wire.set(wireModel, null)
        return
      }

      this.needsValueSync = true
      this.syncValues()
    },

    syncValues() {
      if (!this.needsValueSync || !this.wired() || this.hasPendingUploads()) return

      this.needsValueSync = false

      const held = [].concat(this.$wire.get(wireModel) ?? [])
      const signed = (tmpFilename) =>
        held.find(
          (value) =>
            typeof value === 'string' && value.startsWith('livewire-file:') && value.endsWith(`:${tmpFilename}`)
        ) ?? null

      this.$wire.set(
        wireModel,
        this.files
          .map((file) => file.value ?? (file.tmpFilename ? signed(file.tmpFilename) : null))
          .filter((value) => value !== null && value !== undefined)
      )
    },

    syncFieldError() {
      if (this.isInvalid()) return

      findInField(this._root, 'error')?.remove()
    },

    revoke(entry) {
      if (entry.raw && entry.url) {
        URL.revokeObjectURL(entry.url)
      }
    },

    find(id) {
      return this.files.find((file) => file.id === id) ?? null
    },

    dragStart(index, e) {
      if (!this.sortable) return

      this.dragIndex = index
      e.dataTransfer?.setData('text/plain', String(index))
    },

    dragOverTile(index, e) {
      if (this.dragIndex === index) return
      if (this.dragIndex === null && (!droppable || !draggingFiles(e) || this.$refs.fileInput?.matches(':disabled')))
        return

      this.dragOverIndex = index
    },

    dragLeaveTile(index, e) {
      if (this.dragOverIndex !== index) return
      if (e.currentTarget && e.currentTarget.contains(e.relatedTarget)) return

      this.dragOverIndex = null
    },

    dropOnTile(index, e) {
      this.dragOverIndex = null
      this.dragOver = false

      const fileList = droppedFiles(e)

      if (fileList.length) {
        if (droppable) this.addFiles(fileList)

        return
      }

      this.drop(index)
    },

    drop(index) {
      if (!this.sortable || this.dragIndex === null || this.dragIndex === index) return

      this.move(this.dragIndex, index)
      this.dragIndex = null
    },

    move(from, to) {
      const [moved] = this.files.splice(from, 1)
      this.files.splice(to, 0, moved)

      if (this.multiple() && this.wired()) {
        this.needsValueSync = true
        this.syncValues()
      }

      this.syncInput()
    },

    moveByKey(index, key) {
      if (!this.sortable) return

      const rtl = isRtl(this._root)
      const back = key === 'up' || key === (rtl ? 'right' : 'left')
      const to = index + (back ? -1 : 1)

      if (to < 0 || to >= this.files.length) return

      const focused = document.activeElement

      this.move(index, to)

      this.$nextTick(() => {
        if (focused?.isConnected && document.activeElement !== focused) focused.focus()

        announce(format(movedMessage, { position: to + 1, total: this.files.length }))
      })
    },

    dragEnd() {
      this.dragIndex = null
      this.dragOverIndex = null
    },

    formatSize(bytes) {
      return formatFileSize(bytes)
    }
  }
}
