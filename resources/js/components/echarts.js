import { loadRemoteAssets, debounce, isDarkMode, onColorSchemeChange, emit, mergeOptions } from '../utils'
import { dataOptions } from '../mixins/data-options'
import { serverOptions } from '../mixins/server-options'
import { loadable } from './loadable'

// tk:echarts (tk:chart with that library): loads ECharts from the CDN and renders the options merged with
// data-options in the color scheme's theme, resizing with its box; follows the server's options after an update.
export function echarts() {
  const _loadable = loadable()

  let chart = null
  let source = null

  return {
    ..._loadable,
    ...dataOptions(),
    ...serverOptions(),

    _resizeObserver: null,
    _stopColorScheme: null,

    getChart() {
      return chart
    },

    init() {
      this.load(() =>
        loadRemoteAssets(() => typeof window.echarts?.init === 'function', 'https://cdn.jsdelivr.net/npm/echarts@6')
      )

      this.followServerOptions((next) => {
        if (this.isCompleted() && this.$refs.target) this.render(next)
      })

      this._stopColorScheme = onColorSchemeChange((dark) => {
        if (!chart) return

        chart.setTheme(dark ? 'dark' : null)

        if (source) chart.setOption(source, { notMerge: true })
      })
    },

    render(options = {}) {
      try {
        if (!chart) {
          chart = window.echarts.init(this.$refs.target, isDarkMode() ? 'dark' : null)

          const resize = debounce(() => chart?.resize(), 100)
          this._resizeObserver = new ResizeObserver(resize)
          this._resizeObserver.observe(this.$refs.target)
        }

        const option = {
          backgroundColor: 'transparent',
          ...mergeOptions(options, this.getDataOptions(this.$refs.target))
        }
        const replaceMerge = Object.keys(source ?? {}).filter((key) => !(key in option))

        if ('series' in option) replaceMerge.push('series')

        chart.setOption(option, { replaceMerge })
        source = option
        emit(this.$refs.target, 'rendered', { chart }, { later: true })
      } catch (e) {
        this.fail(e)
      }
    },

    destroy() {
      _loadable.destroy.call(this)
      this.stopFollowingServerOptions()
      this._stopColorScheme?.()
      this._resizeObserver?.disconnect()
      this._resizeObserver = null
      chart?.dispose()
      chart = null
      source = null
    }
  }
}
