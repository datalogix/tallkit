import { menuItem } from '../mixins/menu-item'

// A checkbox tk:menu.choice: toggles `checked`, or inside a choice group adds or removes its value.
export function menuCheckbox(checked) {
  return menuItem(checked, 'checkbox')
}
