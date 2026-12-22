import { announce, dataKey, dataSelector, queryAllData, bind, emit, eventName, toNumber } from '../utils'

const NOTIFICATION_EVENT = '.Illuminate\\Notifications\\Events\\BroadcastNotificationCreated'
const listening = new Map()

let warned = false

// tk:notification: "Mark all as read" dismisses the items of its tab, and with `channel` new notifications arrive
// through Laravel Echo (window.Echo, warned once when missing).
export function notification({ channel = null } = {}) {
  return {
    _onNotification: null,
    _unreadObserver: null,

    init() {
      const root = this.$el

      bind(root, {
        ['@click'](e) {
          const button = e.target.closest(dataSelector('notification-mark-all'))

          if (!button) return

          const scope = button.closest('[role=tabpanel]') ?? root

          queryAllData(scope, 'notification-item').forEach((el) => emit(el, eventName('dismiss')))
        }
      })

      const unreadKey = dataKey('notification-unread')
      let unread = toNumber(root.getAttribute(unreadKey), 0)

      this._unreadObserver = new MutationObserver(() => {
        const next = toNumber(root.getAttribute(unreadKey), 0)

        if (next > unread) announce(root.getAttribute(dataKey('notification-announce')))

        unread = next
      })
      this._unreadObserver.observe(root, { attributes: true, attributeFilter: [unreadKey] })

      if (!channel || !this.$wire) return

      if (!window.Echo) {
        if (!warned) console.warn('[tallkit] <tk:notification echo> needs Laravel Echo on the page (window.Echo).')
        warned = true
        return
      }

      this._onNotification = () => this.$wire.$refresh()

      window.Echo.private(channel).notification(this._onNotification)
      listening.set(channel, (listening.get(channel) ?? 0) + 1)
    },

    destroy() {
      this._unreadObserver?.disconnect()

      if (!this._onNotification || !window.Echo) return

      const subscription = window.Echo.private(channel)

      subscription.stopListeningForNotification
        ? subscription.stopListeningForNotification(this._onNotification)
        : subscription.stopListening(NOTIFICATION_EVENT, this._onNotification)
      this._onNotification = null

      const left = (listening.get(channel) ?? 1) - 1

      if (left > 0) {
        listening.set(channel, left)
      } else {
        listening.delete(channel)
        window.Echo.leave(channel)
      }
    }
  }
}
