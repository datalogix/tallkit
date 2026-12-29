// Screenshots the examples of every component doc, served by the workbench at /examples/<component>.
// From the package root, with `composer serve` running:
// node .claude/skills/browser-test/browser.mjs http://127.0.0.1:8000/examples/button .claude/skills/visual-test/visual.mjs
// Env: VISUAL_ONLY=button,modal (components to run), VISUAL_FROM=modal (resume from that one, in name order),
// VISUAL_BASELINE=1 (save the shots as the baseline).
import { existsSync, mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'

const PACKAGE = fileURLToPath(new URL('../../../', import.meta.url))
const OUT = join(PACKAGE, 'workbench/visual')
const VARIANTS = [
  { name: 'light', width: 1280, height: 900, scheme: 'light', mobile: false },
  { name: 'dark', width: 1280, height: 900, scheme: 'dark', mobile: false },
  { name: 'mobile-light', width: 375, height: 812, scheme: 'light', mobile: true },
  { name: 'mobile-dark', width: 375, height: 812, scheme: 'dark', mobile: true },
  { name: 'rtl', width: 1280, height: 900, scheme: 'light', mobile: false, dir: 'rtl' }
]

const only = process.env.VISUAL_ONLY?.split(',').filter(Boolean)
const path = (name) => `/examples/${name}`
const pages = readdirSync(join(PACKAGE, 'docs/components'))
  .filter((file) => file.endsWith('.md'))
  .map((file) => file.slice(0, -3))
  .filter((name) => !only || only.includes(name))
  .filter((name) => !process.env.VISUAL_FROM || name >= process.env.VISUAL_FROM)
  .sort()

// Chrome repeats the top of the page in a screenshot taller than its 16384 px texture limit:
// a long page is shot in parts of this height, saved as <page>-<variant>.png, <page>-<variant>-2.png...
const PART = 16384
const partFile = (name, variant, index) => `${name}-${variant}${index ? `-${index + 1}` : ''}.png`

const baseline = process.env.VISUAL_BASELINE === '1'
const dirs = { current: join(OUT, 'current'), baseline: join(OUT, 'baseline'), diff: join(OUT, 'diff') }

for (const dir of Object.values(dirs)) mkdirSync(dir, { recursive: true })

// Pixels whose channels differ by more than 32 count as changed; the diff image paints them red.
const compare = (page, before, after) =>
  page.eval(`(async () => {
    const load = (src) => new Promise((done, fail) => {
      const image = new Image()
      image.onload = () => done(image)
      image.onerror = fail
      image.src = 'data:image/png;base64,' + src
    })
    const [a, b] = await Promise.all([load(${JSON.stringify(before)}), load(${JSON.stringify(after)})])
    const width = Math.max(a.width, b.width)
    const height = Math.max(a.height, b.height)
    const pixels = (image) => {
      const ctx = Object.assign(document.createElement('canvas'), { width, height }).getContext('2d')
      ctx.drawImage(image, 0, 0)
      return ctx.getImageData(0, 0, width, height)
    }
    const pa = pixels(a)
    const pb = pixels(b)
    const canvas = Object.assign(document.createElement('canvas'), { width, height })
    const ctx = canvas.getContext('2d')
    ctx.globalAlpha = 0.25
    ctx.drawImage(b, 0, 0)
    const out = ctx.getImageData(0, 0, width, height)
    let changed = 0
    for (let i = 0; i < pa.data.length; i += 4) {
      const delta = Math.max(...[0, 1, 2, 3].map((c) => Math.abs(pa.data[i + c] - pb.data[i + c])))
      if (delta > 32) {
        changed++
        out.data.set([255, 0, 0, 255], i)
      }
    }
    ctx.putImageData(out, 0, 0)
    return {
      percent: Math.round((changed / (width * height)) * 10000) / 100,
      resized: a.width !== b.width || a.height !== b.height,
      image: changed ? canvas.toDataURL('image/png').split(',')[1] : null
    }
  })()`)

// Waits for what changes a shot without being a change in the page.
const settle = async (page) => {
  await page.wait(300)
  // Chart libraries animate in JavaScript, past the CSS that stops animations.
  if (await page.eval(`!!document.querySelector('canvas, .apexcharts-canvas, .frappe-chart, [_echarts_instance_]')`)) {
    await page.wait(1500)
  }
  await page.eval('document.fonts.ready.then(() => true)').catch(() => {})
  await page
    .waitFor(`document.fonts.status === 'loaded' && [...document.images].every((image) => image.complete)`)
    .catch(() => {})
}

// An icon missing from the manifest renders nothing and is fetched after the response, so it shows on the next load:
// the page is loaded until two loads in a row render the same number of icons, before its first shot.
const warmIcons = (page, url) =>
  Promise.race([
    page.eval(`(async () => {
      const count = async () => ((await (await fetch(${JSON.stringify(url)})).text()).match(/data-tallkit-icon[\\s=>]/g) || []).length
      let last = await count()
      for (let tries = 0; tries < 5; tries++) {
        const next = await count()
        if (next === last) return next
        last = next
        await new Promise((done) => setTimeout(done, 500))
      }
      return last
    })()`),
    page.wait(20000)
  ]).catch(() => {})

const report = []

export default async (page) => {
  const origin = await page.eval('location.origin')
  let stuck = null

  // A scrollbar that comes and goes while a page loads would change the width of its content.
  await page.send('Emulation.setScrollbarsHidden', { hidden: true })

  for (const name of pages) {
    if (stuck) break

    const entry = { name, errors: [], variants: {} }
    const errorsBefore = page.errors.length

    await warmIcons(page, `${origin}${path(name)}`)

    for (const variant of VARIANTS) {
      if (stuck) break

      const shot = {}

      entry.variants[variant.name] = shot

      try {
        // A shot that hangs (a stuck load or CDP call) fails alone instead of stopping the run.
        await Promise.race([
          (async () => {
            await page.send('Emulation.setDeviceMetricsOverride', {
              width: variant.width,
              height: variant.height,
              deviceScaleFactor: 1,
              mobile: variant.mobile
            })
            await page.send('Emulation.setEmulatedMedia', {
              features: [
                { name: 'prefers-color-scheme', value: variant.scheme },
                { name: 'prefers-reduced-motion', value: 'reduce' }
              ]
            })
            await page.goto(`${origin}${path(name)}`)
            await page.waitFor('document.head && document.body')
            // Stops animations, transitions and the caret so shots are stable between runs.
            await page.eval(
              `document.head.insertAdjacentHTML('beforeend', '<style>*,*::before,*::after{animation-duration:0s!important;animation-delay:0s!important;animation-iteration-count:1!important;transition:none!important;caret-color:transparent!important}</style>')`
            )
            // The spinners animate inside the SVG of their mask, which no CSS stops.
            await page.eval(
              `document.querySelectorAll('[style*="%3Canimate"]').forEach((el) => el.setAttribute('style', el.getAttribute('style').replace(/%3Canimate.*?\\/%3E/g, '')))`
            )
            // Set after load: logical properties follow it live.
            if (variant.dir) await page.eval(`document.documentElement.dir = '${variant.dir}'`)
            // Charts and images change the height once loaded.
            await settle(page)
            // captureBeyondViewport would resize the viewport during the shot, which shifts RTL pages.
            const height = await page.eval('document.documentElement.scrollHeight')
            if (height > variant.height) {
              await page.send('Emulation.setDeviceMetricsOverride', {
                width: variant.width,
                height,
                deviceScaleFactor: 1,
                mobile: variant.mobile
              })
              await page.wait(100)
            }
            await settle(page)

            // The viewport, grown to the page height above: what a single shot would hold.
            const pageHeight = await page.eval('window.innerHeight')
            const parts = Math.ceil(pageHeight / PART)
            const target = baseline ? dirs.baseline : dirs.current

            // Parts left from a longer page in an earlier run.
            for (const dir of [target, dirs.diff]) {
              for (let index = parts; existsSync(join(dir, partFile(name, variant.name, index))); index++) {
                rmSync(join(dir, partFile(name, variant.name, index)))
              }
            }

            shot.parts = []

            for (let index = 0; index < parts; index++) {
              const part = partFile(name, variant.name, index)
              const y = index * PART
              const { data } = await page.send('Page.captureScreenshot', {
                format: 'png',
                clip: {
                  x: 0,
                  y,
                  width: variant.width,
                  height: Math.min(PART, pageHeight - y),
                  scale: 1
                }
              })

              writeFileSync(join(target, part), Buffer.from(data, 'base64'))

              const result = { file: part }
              const before = join(dirs.baseline, part)

              shot.parts.push(result)

              if (baseline) continue

              if (!existsSync(before)) {
                // A part the baseline does not have: the page grew (the first one means no baseline yet).
                if (index) Object.assign(result, { percent: 100, resized: true })
                continue
              }

              const { percent, resized, image } = await compare(page, readFileSync(before).toString('base64'), data)

              Object.assign(result, { percent, resized })

              if (image) writeFileSync(join(dirs.diff, part), Buffer.from(image, 'base64'))
            }

            // The page shrank: the baseline has parts this run did not shoot.
            for (let index = parts; existsSync(join(dirs.baseline, partFile(name, variant.name, index))); index++) {
              if (!baseline) shot.removed = true
              else rmSync(join(dirs.baseline, partFile(name, variant.name, index)))
            }

            // The page's change is its most changed part.
            const percents = shot.parts.map((part) => part.percent ?? 0)
            const percent = Math.max(shot.removed ? 100 : 0, ...percents)

            if (percent) shot.percent = percent
            if (shot.removed || shot.parts.some((part) => part.resized)) shot.resized = true
          })(),
          page.wait(30000).then(() => {
            throw new Error('Timed out after 30 s')
          })
        ])
      } catch (error) {
        shot.failed = error.message

        // A hung shot can leave the tab stuck, failing every shot after it: stop its script and leave the page.
        if (error.message.startsWith('Timed out')) {
          const recovered = await Promise.race([
            page
              .send('Runtime.terminateExecution')
              .then(() => page.send('Page.navigate', { url: 'about:blank' }))
              .then(() => true),
            page.wait(5000).then(() => false)
          ]).catch(() => false)

          if (!recovered) stuck = name
        }
      }
    }

    entry.errors = [...new Set(page.errors.slice(errorsBefore))]
    report.push(entry)
    console.error(`${name}: ${entry.errors.length} errors`)
  }

  if (stuck) console.error(`The browser stopped answering at ${stuck}: run again with VISUAL_FROM=${stuck}`)

  if (!baseline) writeGallery(origin)

  return report
    .filter((entry) => entry.errors.length || Object.values(entry.variants).some((shot) => shot.percent || shot.failed))
    .map(({ name, errors, variants }) => ({ name, errors, variants }))
}

function writeGallery(origin) {
  const escape = (text) => String(text).replace(/[&<>"]/g, (c) => `&#${c.charCodeAt(0)};`)
  const rows = report.map(({ name, errors, variants }) => {
    const changed = Object.values(variants).some((shot) => shot.percent || shot.failed)
    const cells = VARIANTS.map(({ name: variant }) => {
      const shot = variants[variant]
      const parts = shot.parts ?? [{ file: `${name}-${variant}.png` }]
      // One link per changed part: "diff 2" for the second part of a long page.
      const links = parts
        .filter((part) => part.percent)
        .map((part) => {
          const label = parts.length > 1 ? ` ${parts.indexOf(part) + 1}` : ''
          const size = part.resized ? ' (size)' : ''

          return `<a href="diff/${part.file}">diff${label} ${part.percent}%${size}</a> <a href="baseline/${part.file}">baseline${label}</a>`
        })
        .join(' ')
      const removed = shot.removed ? '<b>shorter than the baseline</b>' : ''
      const images = parts
        .map((part) => `<a href="current/${part.file}"><img loading="lazy" src="current/${part.file}"></a>`)
        .join('')

      return `<figure><figcaption>${variant} ${links} ${removed} ${shot.failed ? `<b>${escape(shot.failed)}</b>` : ''}</figcaption>${images}</figure>`
    })

    return `<section data-name="${name}" data-flag="${errors.length || changed ? 1 : 0}">
      <h2><a href="${origin}${path(name)}">${name}</a></h2>
      ${errors.length ? `<ul>${errors.map((error) => `<li>${escape(error)}</li>`).join('')}</ul>` : ''}
      <div class="shots">${cells.join('')}</div>
    </section>`
  })

  writeFileSync(
    join(OUT, 'index.html'),
    `<!doctype html><meta charset="utf-8"><title>TALLKit visual test</title>
<style>
  body { font: 14px system-ui, sans-serif; margin: 16px; background: #f4f4f5; color: #18181b }
  header { position: sticky; top: 0; background: #f4f4f5; padding: 8px 0; display: flex; gap: 16px; align-items: center; z-index: 1 }
  section { background: #fff; border-radius: 8px; padding: 12px; margin: 12px 0 }
  section[data-flag="1"] { outline: 2px solid #dc2626 }
  h2 { margin: 0 0 8px; font-size: 16px }
  ul { color: #dc2626; margin: 0 0 8px }
  .shots { display: grid; grid-template-columns: 2fr 2fr 1fr 1fr; gap: 8px; align-items: start }
  figure { margin: 0; max-height: 600px; overflow: auto; border: 1px solid #e4e4e7 }
  figcaption { font-size: 12px; padding: 4px; position: sticky; top: 0; background: #fff }
  img { width: 100%; display: block }
  b { color: #dc2626 }
</style>
<header>
  <input id="q" placeholder="Filter pages" autofocus>
  <label><input id="flagged" type="checkbox"> Only errors and changes</label>
  <span>${report.length} pages, ${report.filter((entry) => entry.errors.length).length} with errors, generated ${new Date().toLocaleString()}</span>
</header>
${rows.join('\n')}
<script>
  const update = () => document.querySelectorAll('section').forEach((section) => {
    section.hidden = !section.dataset.name.includes(q.value.trim()) || (flagged.checked && section.dataset.flag !== '1')
  })
  q.addEventListener('input', update)
  flagged.addEventListener('change', update)
</script>`
  )
}
