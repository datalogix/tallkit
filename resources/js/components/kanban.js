import { emit } from '../utils'

export function kanban({ group = 'kanban' } = {}) {
  return {
    group,

    // Called by the column a card lands in, with the card's key, its new index there and that column's key.
    moved(card, position, column) {
      emit(this.$root, 'moved', { card, column, position })
    }
  }
}
