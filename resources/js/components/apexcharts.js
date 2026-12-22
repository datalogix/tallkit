import { loadRemoteAssets, isDarkMode, onColorSchemeChange, emit, mergeOptions } from '../utils'
import { dataOptions } from '../mixins/data-options'
import { serverOptions } from '../mixins/server-options'
import { loadable } from './loadable'

// tk:apexcharts (tk:chart with that library): loads ApexCharts from the CDN and renders the options merged with
// data-options; follows the color scheme unless the options set theme.mode, and the server's options after an update.
export function apexcharts() {
  const _loadable = loadable()

  let chart = null
  let source = null

  return {
    ..._loadable,
    ...dataOptions(),
    ...serverOptions(),

    _fixedMode: false,
    _palette: 'palette1',
    _stopColorScheme: null,

    getChart() {
      return chart
    },

    init() {
      this.load(() => loadRemoteAssets(() => !!window.ApexCharts, 'https://cdn.jsdelivr.net/npm/apexcharts@5'))

      this.followServerOptions((next) => {
        if (this.isCompleted() && this.$refs.target) this.render(next)
      })

      this._stopColorScheme = onColorSchemeChange(() => {
        if (!chart || this._fixedMode || !source) return

        chart.destroy()
        chart = null
        this.render(source)
      })
    },

    render(options = {}) {
      try {
        const merged = mergeOptions(options, this.getDataOptions(this.$refs.target))

        this._fixedMode ||= !!merged.theme?.mode

        if (!this._fixedMode) {
          this._palette = merged.theme?.palette ?? this._palette
          merged.theme = { ...merged.theme, palette: this._palette, mode: isDarkMode() ? 'dark' : 'light' }
          merged.chart = { background: 'transparent', ...merged.chart }
        }

        if (chart && Object.keys(source).every((key) => key in options)) {
          chart.updateOptions(merged)
        } else {
          chart?.destroy()
          chart = new window.ApexCharts(this.$refs.target, merged)
          chart.render()
        }

        source = options

        emit(this.$refs.target, 'rendered', { chart }, { later: true })
      } catch (e) {
        this.fail(e)
      }
    },

    destroy() {
      _loadable.destroy.call(this)
      this.stopFollowingServerOptions()
      this._stopColorScheme?.()
      chart?.destroy()
      chart = null
      source = null
    }
  }
}
