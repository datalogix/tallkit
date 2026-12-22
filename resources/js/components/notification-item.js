import { dismissible } from '../mixins/dismissible'

// A tk:notification.item: collapses away when dismissed (its button or tallkit:dismiss).
export function notificationItem() {
  return {
    ...dismissible('collapse')
  }
}
