import { checkAll } from '../mixins/check-all'

// tk:checkbox.all: checks and unchecks the checkboxes of its `group`, or without one those of its form or Livewire
// component that are in no group; shows mixed while only some are checked.
export function checkboxAll({ group = '' } = {}) {
  return checkAll('checkbox', group)
}
