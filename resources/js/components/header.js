import { stickable } from '../mixins/stickable'

// A sticky tk:header: sticks at the top it had in the flow (see stickable).
export function header() {
  return {
    ...stickable()
  }
}
