import { emit } from '../utils'

// tk:kanban: the board its columns report to, emitting `moved` with the card, its column and position; `group` (an
// id per board) keeps cards from moving between boards.
export function kanban({ group = 'kanban' } = {}) {
  return {
    group,

    // Called by the column a card lands in, with the card's key, its new index there and that column's key.
    moved(card, position, column) {
      emit(this.$root, 'moved', { card, column, position })
    }
  }
}
