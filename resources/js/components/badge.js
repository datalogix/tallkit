import { dismissible } from '../mixins/dismissible'

// A closable tk:badge: its close button fades it out (see dismissible).
export function badge() {
  return {
    ...dismissible('fade')
  }
}
