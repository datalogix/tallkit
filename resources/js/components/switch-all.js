import { checkAll } from '../mixins/check-all'

// tk:switch.all: checkboxAll for switches.
export function switchAll({ group = null } = {}) {
  return checkAll('switch', group)
}
