import { stickable } from '../mixins/stickable'

// A sticky tk:aside: sticks at the top it had in the flow, as tall as the viewport below it.
export function aside() {
  return {
    ...stickable()
  }
}
