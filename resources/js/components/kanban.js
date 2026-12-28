import { emit } from '../utils'

export function kanban({ group = 'kanban' } = {}) {
  return {
    group,

    moved(card, position, column) {
      emit(this.$root, 'moved', { card, column, position })
    }
  }
}
