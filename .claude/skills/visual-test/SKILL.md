---
name: visual-test
description: Screenshot the doc examples of every TALLKit component (light, dark, mobile and RTL) on the workbench, compare each shot with a baseline taken before the change and build an HTML gallery that flags console errors and visual changes. Use when asked to check the components visually or to look for visual regressions after a change in a view, the CSS or shared code, and before a release.
argument-hint: [baseline] [component,component...]
---

# Visual test

Arguments: `$ARGUMENTS`

It answers "what else changed on screen?". For clicks, keyboard, focus and opened panels, use the
`browser-test` skill, whose driver (`browser.mjs`) and workbench this one shares.

## Running

1. Start the workbench with `composer serve` in the background, as `browser-test` explains (and
   stop it the same way at the end).
2. Save the baseline **before** the change. If the change is already made, take it from a clean
   checkout of `main` (ask before setting aside uncommitted work).
3. Make the change; `npm run workbench` after changing classes or CSS, `npm run build` after JS.
4. Compare, and review the flagged components.

```bash
# The URL only opens the browser on the workbench; the script visits every component
RUN="node .claude/skills/browser-test/browser.mjs http://127.0.0.1:8000/examples/button .claude/skills/visual-test/visual.mjs"

VISUAL_BASELINE=1 sh -c "$RUN"         # save the baseline
sh -c "$RUN"                           # compare with it and build the gallery
VISUAL_ONLY=button,modal sh -c "$RUN"  # only some components (also with VISUAL_BASELINE=1)
VISUAL_FROM=modal sh -c "$RUN"         # resume from a component, in name order
```

The full run takes about 15 minutes: run it in the background.

## What is shot

- `/examples/<component>` (`workbench/app/Examples.php`) renders every ```` ```blade ```` block of
  `docs/components/<component>.md` from the working tree. A new doc needs no change here.
- The examples are still: their `wire:` attributes are removed, since no Livewire component is
  behind them. One that needs state (an undefined variable, `$this`, `$wire`, an `'action' =>`
  item, `confirm`) or is a whole document shows as `Skipped: <why>`. `table` and `pagination` have
  only such examples, so they are not covered: check them with `browser-test`.
- Five shots per component, full height: `light`, `dark` (1280×900), `mobile-light`,
  `mobile-dark` (375×812) and `rtl` (`dir="rtl"` set on `<html>` after load).
- Before its first shot, each page is loaded until two loads in a row render the same number of icons
  (`data-tallkit-icon`): an icon missing from the manifest renders nothing and is fetched after the
  response, so the first load lacks it. Every shot waits for the fonts and images too.
- Animations (also the spinners', inside their SVG), transitions, the caret and the scrollbars are off, so an unchanged page gives 0%.
- A page taller than 16384 px is shot in parts (`<component>-<variant>-2.png`...); a part added or
  gone counts as 100%.
- A shot that hangs fails after 30 s. If the browser stops answering, the run ends with the
  component to resume from (`VISUAL_FROM`).

## Reviewing

Output in `workbench/visual/` (not in git): `baseline/`, `current/`, `diff/` (changed pixels in red)
and `index.html`, the gallery, where flagged components have a red outline. The JSON printed at the
end lists only components with errors, a change or a failed shot.

Read the PNGs of the flagged components and look for: text cut off or overlapping, horizontal
overflow on mobile, low contrast or light surfaces left in dark mode, missing icons, components that
did not initialize, misaligned groups. Report per component and variant what you saw; don't fix
anything without approval.

Expected noise, to name and not report as a problem: a 404 of an example whose URL is fictitious
(`/reports/sales`, the `/api/...` endpoints of `loadable`), examples that show the current date or time when the baseline is from another
day, and images from other sites that failed to load.
