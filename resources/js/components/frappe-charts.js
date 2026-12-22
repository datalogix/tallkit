import { loadRemoteAssets, debounce, emit, mergeOptions } from '../utils'
import { dataOptions } from '../mixins/data-options'
import { serverOptions } from '../mixins/server-options'
import { loadable } from './loadable'

// tk:chart with library="frappe-charts": loads Frappe Charts from the CDN and renders the options merged with
// data-options, drawn again when the server's options change after an update.
export function frappeCharts() {
  const _loadable = loadable()

  let chart = null

  return {
    ..._loadable,
    ...dataOptions(),
    ...serverOptions(),

    _resizeObserver: null,

    getChart() {
      return chart
    },

    init() {
      this.load(() => loadRemoteAssets(() => !!window.frappe?.Chart, 'https://cdn.jsdelivr.net/npm/frappe-charts@1'))

      this.followServerOptions((next) => {
        if (this.isCompleted() && this.$refs.target) this.render(next)
      })
    },

    render(options = {}) {
      try {
        chart?.destroy?.()
        chart = new window.frappe.Chart(
          this.$refs.target,
          mergeOptions(options, this.getDataOptions(this.$refs.target))
        )

        if (chart.boundDrawFn) {
          chart.resizeObserver?.disconnect()
          window.removeEventListener('resize', chart.boundDrawFn)
          window.removeEventListener('orientationchange', chart.boundDrawFn)

          this._resizeObserver?.disconnect()
          this._resizeObserver = new ResizeObserver(
            debounce(() => {
              try {
                chart?.draw?.(true)
              } catch {
                requestAnimationFrame(() => {
                  try {
                    chart?.draw?.(true)
                  } catch {}
                })
              }
            }, 100)
          )
          this._resizeObserver.observe(this.$refs.target)
        }
        emit(this.$refs.target, 'rendered', { chart }, { later: true })
      } catch (e) {
        this.fail(e)
      }
    },

    destroy() {
      _loadable.destroy.call(this)
      this.stopFollowingServerOptions()
      this._resizeObserver?.disconnect()
      this._resizeObserver = null
      chart?.destroy?.()
      chart = null
    }
  }
}
