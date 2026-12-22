import { menuItem } from '../mixins/menu-item'

// A radio tk:menu.choice: checks itself, or inside a choice group sets the group's value to its own.
export function menuRadio(checked) {
  return menuItem(checked, 'radio')
}
