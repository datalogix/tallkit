---
name: browser-test
description: Test a TALLKit component in a real browser (headless Chrome) against the package workbench (workbench/, served by Testbench) - clicks, keyboard, focus, DOM state, console errors and Alpine init time. Use when asked to test or check a component in the browser, to confirm a change works, or to measure init cost; the review-component and document-component skills use it for their browser checks.
argument-hint: <component> [what to check]
---

# Browser test

Arguments: `$ARGUMENTS`

Test the component yourself and report what you saw. Do not hand the steps to the user to run:
ask them only when the case is out of reach of a headless browser (a real screen reader, a
physical device), and then give the exact steps and the expected result.

## The workbench

`workbench/` is an Orchestra Workbench app inside this package, served by Testbench, so it
runs the working tree. Write the page each test needs: its only pages of its own are
`/examples/<component>`, the still doc examples that the `visual-test` skill shoots.

- Start it with `composer serve` (builds the Tailwind CSS, then `testbench serve`) in the
  background; the base URL is `http://127.0.0.1:8000`. Stop it when the tests are done with
  `pkill -INT -f "testbench serve"`: on exit it purges the files `testbench serve` writes into
  the Testbench skeleton, which otherwise make about 90 Pest tests fail (`no such table: cache`).
  If that happens, run `vendor/bin/testbench workbench:purge-skeleton`.
- A Livewire page is `workbench/resources/views/pages/<name>.blade.php`, at
  `/components/<name>`: a single-file component (`new class extends Component { ... }` with the
  state it needs, then the markup in one root element), rendered in
  `workbench/resources/views/layouts/app.blade.php`. Any file there is routed with no change to
  `workbench/routes/web.php`.
- Some props behave differently inside Livewire (`tk:input` ignores `value`, for example). For
  behavior outside Livewire, write `workbench/resources/views/plain/<name>.blade.php`, at
  `/plain/<name>`, wrapped in `<tk:html :styles="['/workbench.css']">` itself. Use
  `wire:model` or `x-model` for initial values. `Livewire.first()` returns the page component's
  `$wire` (`Livewire.first().$set('name', 1)`, `Livewire.first().name`).
- Pages are test fixtures: give elements `id="t-..."` and cover edge cases freely. Name them
  after the component (`modal.blade.php`, `modal-nested.blade.php`) and delete them after the
  test unless the user asks to keep one. A route a page needs (a JSON response for
  `fetchable`, say) goes in `workbench/routes/web.php` and goes away with the page.
- The package serves its bundle from `dist/`: after any JS change, run `npm run build` before
  testing. The Tailwind classes are compiled into `workbench/dist/app.css` from the package views,
  `resources/css` and the workbench views: after changing classes or CSS, or adding a page that
  uses new classes, run `npm run workbench` and reload.

## Running a test

`node .claude/skills/browser-test/browser.mjs <url> <steps.mjs>`

It starts headless Chrome, opens the URL, runs the steps and prints `{ result, errors }` as
JSON, or `{ out, errors }` when a step throws (`out` holds what the steps stored in `page.out`
before it, and the stack goes to stderr, exit code 1), where `errors` holds every console
error, uncaught exception and failed HTTP response.
It needs Node 22+ and Chrome (the macOS default path, or `CHROME_PATH`), and no extension or
other setup. Write the steps file in the scratchpad:

```js
export default async (page) => {
  await page.click('#t-first button')
  await page.press('ArrowDown')

  page.out.focused = await page.eval('document.activeElement.id')

  return page.out
}
```

| `page` | What it does |
|--------|--------------|
| `click(selector)` | Real mouse events at the element's center, so `mousedown` and focus behave as for a user. Throws when the element is missing or not visible. |
| `hover(selector)` | Moves the mouse to the element's center (`mouseenter`, `mouseover`), e.g. for tooltips and submenus. Throws like `click`. |
| `press(key, { shift, ctrl, alt, meta })` | A real key press: a single character (`a`, `7`, `/`, for typeahead), `Tab`, `Enter`, `Escape`, `' '` (Space), `Backspace`, `Delete`, the four arrows, `Home`, `End`, `PageUp`, `PageDown`. With `ctrl`, `alt` or `meta` it is a shortcut and inserts no text (`press('Enter', { ctrl: true })`). |
| `type(text)` | Inserts text into the focused element, firing `input`. |
| `eval(expression)` | Evaluates JavaScript in the page and returns the value; promises are awaited. |
| `waitFor(expression)` | Polls until the expression is truthy, e.g. after a Livewire request. Throws after 5 s. |
| `measureInit(selector, runs)` | Best time in ms of re-initializing Alpine on that element's subtree (see below). |
| `goto(url)`, `wait(ms)`, `screenshot(file)` | Navigation, a fixed pause, a PNG of the page. |
| `send(method, params)` | A raw Chrome DevTools Protocol command (`Emulation.setEmulatedMedia`, ...). |
| `out` | An object printed even when a later step throws. Store results in it as you go. |
| `errors` | The console errors, uncaught exceptions, HTTP responses with status 400 or above (`HTTP 500 http://127.0.0.1:8000/livewire/update`) and JavaScript dialogs (`Dialog (confirm): ...`, accepted automatically so they don't block the page) collected so far. |

- Exercise the scenario the way a user would (click, type, Tab and arrow keys), then read the
  DOM state and `document.activeElement` with `eval`. Calling `el.click()` or `el.focus()`
  from `eval` skips what a real interaction triggers; use it only to set a scene.
- A step that throws ends the run, so keep partial results in `page.out`.
- `click` takes a CSS selector. For an element with no id, mark it first:
  `page.eval("...find it....setAttribute('data-go', '1')")`, then `click('[data-go]')`.
- Check `errors` at the end: a clean console is part of the result.

## Measuring Alpine init

To know what a component costs in the browser, render a few hundred instances inside one
wrapper on a workbench page and measure the wrapper:

```js
export default async (page) => ({ init: await page.measureInit('#t-perf') })
```

`measureInit` destroys the Alpine tree under the element, puts the same HTML back (without the
elements `x-for` and `x-if` rendered, which their templates render again), runs
`Alpine.initTree` and returns the best of several runs. Measure the same wrapper with the
component left out (a query string that switches it off works well) and subtract: the
difference divided by the number of instances is the cost per instance. Numbers are comparable
only between runs made this way.

## Reporting

Say which scenarios ran and what each showed, which workbench pages you wrote (and that they
were deleted), and anything you could not exercise. When a scenario fails, give the steps, what was expected and what
happened.
