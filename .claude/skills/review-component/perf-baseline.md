# Performance baseline

## How to measure

- Server render: from the package root, run
  `XDEBUG_MODE=off php -dopcache.enable_cli=1 .claude/skills/review-component/bench.php '<template>' ...`
  with one Blade template per argument. It warms up, then prints the best ms per render of
  five runs of 1000. Herd's PHP has Xdebug on by default, which inflates timings about 8x.
- Run it twice and discard the first: right after views are recompiled the first process is
  2 to 3x slower. Compare before and after under the same conditions.
- Rows dated before 2026-11-19 were measured in the demo app, not through Testbench, and read
  about 5–15% lower; re-measure the row before comparing.
- Rows dated before 2026-11-11 predate the PropsCompiler change and can read 10–20% low;
  re-measure and update the row before calling a gap a regression.
- Browser, only in a run with `perf`: `measureInit` from the `browser-test` skill, on a
  wrapper with a few hundred instances, and again without the component to get the cost per
  instance.

## Recorded numbers

| Component | Case | Result | Date |
|-----------|------|--------|------|
| accordion | `<tk:accordion>` with 1 item with `label` | 0.37 ms | 2026-10-13 |
| accordion | `<tk:accordion>` with 5 items with `label` | 1.77 ms (~0.35 ms per item) | 2026-10-13 |
| address | `<tk:address zipcode="01001000" address="Praça da Sé" number="100" city="São Paulo" state="SP" />` | 0.28 ms | 2026-10-13 |
| address | `<tk:address.form />` | 4.21 ms | 2026-10-13 |
| address | `<tk:address.form name="billing" title="Billing" card />` | 4.69 ms | 2026-10-13 |
| alert | `<tk:alert message="Hi" />` | 0.432 ms | 2026-11-19 |
| alert | `message="Hi" duration="3000" progress closable` | 0.845 ms | 2026-11-19 |
| alert | `type="danger" title="Title" message="Hi" closable` | 0.854 ms | 2026-11-19 |
| apexcharts | `:options` with 1 series of 3 points | 0.591 ms | 2026-11-30 |
| apexcharts | `<tk:apexcharts />` | 0.556 ms (`<tk:loadable>x</tk:loadable>` alone: 0.494 ms) | 2026-11-30 |
| appearance | `<tk:appearance />` | 0.03 ms | 2026-10-13 |
| appearance | `<tk:appearance.menu name="Ada" :items="[...]" />` with 1 item | 3.08 ms | 2026-10-13 |
| appearance | `<tk:appearance.selector />` | 0.79 ms | 2026-10-13 |
| appearance | `<tk:appearance.toggle />` | 0.30 ms | 2026-10-13 |
| aside | `<tk:aside sticky aria-label="Related">x</tk:aside>` | 0.05 ms | 2026-10-13 |
| aside | `<tk:aside>x</tk:aside>` | 0.04 ms | 2026-10-13 |
| autocomplete | `:options` with 100 items | 32.08 ms (~0.3 ms per item) | 2026-11-30 |
| autocomplete | `:options` with 5 items | 2.42 ms (~0.3 ms per item) | 2026-11-30 |
| autocomplete | `<tk:autocomplete name="a" />` | 0.70 ms | 2026-11-30 |
| avatar | `<tk:avatar name="Maria Silva" :user="false" />` | 0.12 ms | 2026-10-13 |
| avatar | `<tk:avatar.group>` with 3 items (`name`, `:user="false"`) | 0.41 ms (~0.13 ms per item) | 2026-10-13 |
| avatar | `<tk:avatar.profile name email :user="false" />` | 0.54 ms | 2026-10-13 |
| avatar | `name src color="auto" tooltip :user="false"` | 0.16 ms | 2026-10-13 |
| badge | `<tk:badge closable>Tag</tk:badge>` | 0.461 ms | 2026-11-11 |
| badge | `<tk:badge href="#x" closable>Tag</tk:badge>` | 0.54 ms | 2026-10-13 |
| badge | `<tk:badge>New</tk:badge>` | 0.15 ms | 2026-10-13 |
| badge | `dot color label` | 0.148 ms | 2026-11-27 |
| brand | `<tk:brand />` (logo file found) | 0.19 ms | 2026-10-13 |
| brand | `logo logo-dark name="Acme"` | 0.26 ms | 2026-10-13 |
| breadcrumb | `<tk:breadcrumb :items>` with 1 item (`label`, `href`) | 0.29 ms | 2026-10-13 |
| breadcrumb | `<tk:breadcrumb :items>` with 3 items | 0.76 ms (~0.25 ms per item) | 2026-10-13 |
| breadcrumb | `<tk:breadcrumb.separator />` | 0.06 ms | 2026-10-13 |
| breadcrumb | `<tk:breadcrumb>` with 3 `<tk:breadcrumb.item label href />` | 0.92 ms | 2026-10-13 |
| button | `<tk:button wire:click="save">Save</tk:button>` (with loading indicator) | 0.25 ms | 2026-10-13 |
| button | `<tk:button.group>` with 2 buttons | 0.27 ms | 2026-10-13 |
| button | `<tk:button>Save</tk:button>` (with the tallkit.defaults lookup, none configured) | 0.157 ms | 2026-11-27 |
| button | `icon="mdi:close"` | 0.214 ms | 2026-11-12 |
| button | `tooltip="Hi"` | 0.15 ms | 2026-10-13 |
| button + input | 300 buttons and 30 inputs, Alpine init | ~15 ms | 2026-10-02 |
| button + input | 300 buttons and 30 inputs, script | ~14 ms | 2026-10-02 |
| button/group | `<tk:button.group>x</tk:button.group>` (wrapper alone) | 0.02 ms | 2026-10-13 |
| button/menu | `<tk:button.menu :items>` with 1 item | 0.55 ms (same parts written by hand: 0.51 ms) | 2026-10-13 |
| button/menu | `<tk:button.menu :items>` with 3 items | 0.93 ms (~0.19 ms per item) | 2026-10-13 |
| calendar | `<tk:calendar name="a" />` | 0.71 ms | 2026-10-14 |
| calendar | `range months="2" today selectable-header week-numbers` | 1.15 ms | 2026-10-14 |
| card | `<tk:card>x</tk:card>` | 0.11 ms | 2026-10-14 |
| card | `title subtitle image alt icon badge` + footer slot | 0.72 ms | 2026-10-14 |
| carousel | 3 `<tk:carousel.slide>` in the slot | 0.84 ms | 2026-11-19 |
| carousel | `<tk:carousel :slides>` with 3 images | 0.93 ms | 2026-11-19 |
| carousel | `autoplay progress thumbnails` with 3 images | 1.38 ms | 2026-11-19 |
| chartjs | `:options` with 1 dataset of 3 points | 0.586 ms | 2026-11-30 |
| chartjs | `<tk:chartjs />` | 0.559 ms | 2026-11-30 |
| checkbox | `<tk:checkbox name="a" label="Accept" />` | 0.43 ms | 2026-11-17 |
| checkbox | `<tk:checkbox.all />` | 0.53 ms | 2026-11-17 |
| checkbox | `<tk:checkbox.group name="c" :options>` with 3 items | 1.79 ms (~0.45 ms per item) | 2026-11-17 |
| clearable | 300 inputs with `x-model` and clearable, `Alpine.initTree` | ~60 ms (~25 ms without clearable) | 2026-10-13 |
| clearable | `<tk:clearable />` | 0.24 ms | 2026-10-13 |
| clearable | `<tk:input name="a" clearable />` | 0.65 ms | 2026-10-13 |
| code | `<tk:code code="echo 1;" language="php" />` | 0.368 ms | 2026-11-19 |
| code | `title="a.php" copyable` | 0.791 ms | 2026-11-19 |
| color-picker | `<tk:color-picker name="a" />` | 1.20 ms | 2026-10-14 |
| color-picker | `<tk:color-picker name="a" trigger="button" />` | 1.20 ms | 2026-10-14 |
| color-picker | `<tk:color-picker.button name="a" />` | 0.77 ms | 2026-10-14 |
| combobox | `:options="range(1, 100)"` | 5.06 ms (~0.03 ms per item, stamped template) | 2026-11-19 |
| combobox | `:options` with 5 items | 2.40 ms | 2026-11-19 |
| combobox | `<tk:combobox name="a" />` | 1.82 ms | 2026-11-19 |
| combobox | `trigger="input" multiple` with 5 items | 2.29 ms | 2026-11-19 |
| command | `<tk:command.modal name="c">` with 1 item in `content` | 1.85 ms | 2026-11-19 |
| command | `<tk:command>` with 3 `<tk:listbox.item>` | 1.89 ms | 2026-11-19 |
| comment | `author role time` with a text (avatar initials, tk:time) | 1.48 ms (machine busy: item measured 2.2 ms in the same run) | 2026-12-21 |
| composer | `<tk:composer name="m" />` | 0.53 ms | 2026-10-14 |
| composer | `submit` + `actionsTrailing` slot with 1 button | 0.73 ms | 2026-10-14 |
| confirm | `<tk:button confirm action="save">Save</tk:button>` (0.33 ms without confirm) | 0.35 ms | 2026-12-09 |
| confirm | `<tk:confirm />` (once per page, rendered by tk:html) | 1.942 ms | 2026-12-09 |
| container | `<tk:container.wrapper container="sm">x</tk:container.wrapper>` | 0.05 ms | 2026-10-14 |
| container | `<tk:container>x</tk:container>` | 0.03 ms | 2026-10-14 |
| content | `<tk:content title="T" />` | 0.16 ms | 2026-10-14 |
| content | `title description icon` + slot + `actions` | 0.46 ms | 2026-10-14 |
| context | `<tk:context>` with a div and a `tk:menu` of 2 items | 0.460 ms | 2026-10-14 |
| copyable | `<tk:copyable content="abc" />` | 0.35 ms | 2026-10-14 |
| copyable | `<tk:input name="a" copyable />` | 0.79 ms (input alone: 0.39 ms) | 2026-10-14 |
| credit-card | `<tk:credit-card />` | 0.11 ms | 2026-11-19 |
| credit-card | `<tk:credit-card.fields />` (3 inputs + month/year selects) | 3.38 ms | 2026-11-23 |
| credit-card | `<tk:credit-card.fields expiration="input" />` (4 inputs) | 1.90 ms | 2026-11-23 |
| credit-card | `<tk:credit-card.form />` (card + fields) | 3.48 ms | 2026-11-23 |
| danger-zone | `<tk:danger-zone modal:confirm="remove" />` (alert + modal.confirm) | 1.989 ms | 2026-10-14 |
| data-list | `:items="[]"` (the empty state) | 0.38 ms | 2026-11-27 |
| data-list | `:items` with 4 pairs (one empty) | 1.69 ms | 2026-11-27 |
| date-picker | `<tk:date-picker name="d" />` | 2.13 ms | 2026-11-19 |
| date-picker | `range presets confirm inputs` (10 presets) | 4.55 ms | 2026-11-19 |
| date-picker | `trigger="input"` | 1.92 ms | 2026-11-19 |
| date-picker | browser: Alpine init per instance, `wire:model`, 50 instances (`measureInit`) | 2.5 ms (33.1 ms before the grid waited for the first open) | 2027-01-01 |
| datetime-picker | browser: Alpine init per instance, `wire:model`, 50 instances (`measureInit`) | 3.7 ms (46.3 ms before) | 2027-01-01 |
| display | `<tk:display label="Total" value="R$ 10,00" />` | 0.33 ms | 2026-10-14 |
| dropdown | `<tk:dropdown.button label="Options" />` | 0.355 ms | 2026-11-19 |
| dropdown | `<tk:dropdown>` + `dropdown.button` + `tk:menu` with 2 items | 0.939 ms | 2026-11-19 |
| echarts | `:options` with 1 series of 3 points | 0.629 ms | 2026-11-30 |
| echarts | `<tk:echarts />` | 0.560 ms | 2026-11-30 |
| editorjs | `<tk:editorjs name="body" label="Body" />` | 0.492 ms | 2026-11-30 |
| element | `<tk:element>Text</tk:element>` | 0.036 ms | 2026-11-11 |
| element | `<tk:text>Hi</tk:text>` (element.wrapper) | 0.135 ms | 2026-10-14 |
| element | `href icon badge kbd` | 0.383 ms | 2026-10-14 |
| empty | `<tk:empty />` | 0.30 ms | 2026-11-27 |
| empty | `title description` + `actions` with a button | 0.62 ms | 2026-11-27 |
| error | `<tk:error name="email" />` without errors | 0.02 ms | 2026-10-14 |
| error | `<tk:error.group />` without errors | 0.02 ms | 2026-10-14 |
| error | `<tk:error>Custom</tk:error>` | 0.08 ms | 2026-10-14 |
| fab | `<tk:fab label="New task" href="/tasks/create" />` (tooltip, icon, spacer) | 0.33 ms | 2026-12-17 |
| fetchable | `<tk:fetchable url="/x" />` (JSON view) | 0.592 ms | 2026-10-14 |
| fetchable | `chart="chartjs"` | 0.595 ms | 2026-10-14 |
| field | `<tk:field inline align="right">x</tk:field>` | 0.028 ms | 2026-11-30 |
| field | `<tk:field.group label prefix>` with a plain input | 0.573 ms | 2026-11-30 |
| field | `<tk:field>x</tk:field>` | 0.024 ms | 2026-11-30 |
| field | `<tk:input>` with `prefix` and `suffix` | 0.972 ms (`<tk:input name="a" />` alone: 0.495 ms) | 2026-11-30 |
| fieldset | `<tk:fieldset>x</tk:fieldset>` | 0.03 ms | 2026-10-14 |
| fieldset | `label description` | 0.35 ms | 2026-10-14 |
| flag | `country="br"` | 0.09 ms | 2026-11-30 |
| footer | `<tk:footer>x</tk:footer>` | 0.041 ms | 2026-10-14 |
| footer | `container sticky variant="inverse"` | 0.086 ms | 2026-10-14 |
| form | `<tk:form action="/s">` with 1 input (submit added) | 1.00 ms | 2026-11-27 |
| form | `<tk:form.card title>` with 1 input | 1.135 ms | 2026-10-14 |
| frappe-charts | `:options` with 1 dataset | 0.583 ms | 2026-11-30 |
| frappe-charts | `<tk:frappe-charts />` | 0.555 ms | 2026-11-30 |
| full-calendar | `:options` with 1 event | 0.573 ms | 2026-11-30 |
| full-calendar | `<tk:full-calendar />` | 0.541 ms | 2026-11-30 |
| google | `<tk:google.fonts families="Inter:wght@400;700" />` | 0.063 ms | 2026-10-14 |
| google | `<tk:google.gtag id="G-TEST" />` | 0.029 ms | 2026-10-14 |
| google | `<tk:google.gtm id="GTM-TEST" />` | 0.029 ms | 2026-10-14 |
| header | `<tk:header>x</tk:header>` | 0.060 ms | 2026-10-14 |
| header | `sticky container` | 0.080 ms | 2026-10-14 |
| heading | `<tk:heading level="2">Title</tk:heading>` | 0.13 ms | 2026-10-14 |
| heatmap | one month, 2 values (31 cells; isoFormat of each cell's label is ~0.8 ms of it) | 2.9 ms (item 0.74 ms in the same run) | 2026-12-21 |
| highlightjs | `<tk:highlightjs language="php" code="echo 1;" />` | 0.296 ms | 2026-10-14 |
| html | `<tk:html>x</tk:html>` (once per page: toast, appearance, scripts) | 3.449 ms | 2026-10-14 |
| html | `meta google-fonts="Inter"` | 3.591 ms | 2026-10-14 |
| icon | `<tk:icon icon="mdi:home" />` | 0.035 ms | 2026-11-12 |
| icon | `tooltip="Home"` | 0.048 ms | 2026-10-14 |
| image | `<tk:image src alt />` | 0.44 ms (busy machine: `<tk:avatar src alt />` read 1.64 ms in the same run) | 2026-12-31 |
| image | `src alt ratio="16/9" rounded caption` | 0.67 ms | 2026-12-31 |
| input | `<tk:input />` | 0.16 ms | 2026-10-13 |
| input | `<tk:input name="a" />` | 0.404 ms | 2026-11-11 |
| input | `mask="(99) 99999-9999"` | 0.382 ms | 2026-10-14 |
| input | `type="password"` (viewable) | 0.672 ms | 2026-10-14 |
| input | `stepper min="0" max="10"` | 2.61 ms (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| item | `title description icon` | 0.55 ms | 2026-11-30 |
| item.group | 3 rows with `key` | 3.32 ms (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| item.group | the same with `sortable` | 9.78 ms (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| kanban | one column, one card | 0.63 ms | 2026-11-30 |
| kbd | `<tk:kbd>Ctrl K</tk:kbd>` | 0.11 ms | 2026-10-14 |
| label | `<tk:label for="x">Name</tk:label>` | 0.107 ms | 2026-10-14 |
| label | `label-append info` | 0.186 ms | 2026-10-14 |
| layout | `<tk:layout.auth>x</tk:layout.auth>` | 0.70 ms | 2026-10-14 |
| layout | `<tk:layout.error />` | 0.23 ms | 2026-10-14 |
| layout | `<tk:layout.header>x</tk:layout.header>` | 1.49 ms | 2026-10-14 |
| layout | `<tk:layout.sidebar>x</tk:layout.sidebar>` | 1.27 ms | 2026-10-14 |
| legend | `<tk:legend label="Address" />` | 0.16 ms | 2026-10-14 |
| link | `<tk:link href="/x">Go</tk:link>` | 0.21 ms | 2026-10-14 |
| list | `<tk:list :items>` with 3 items | 0.42 ms (~0.13 ms per item) | 2026-10-14 |
| listbox | `<tk:listbox>` with 3 `listbox.item` (search + no-records) | 1.87 ms | 2026-11-19 |
| loadable | `<tk:loadable>x</tk:loadable>` | 0.494 ms (the empty state renders `<tk:empty />`, ~0.33 ms) | 2026-11-30 |
| loading | `<tk:loading />` | 0.053 ms | 2026-10-14 |
| loading | `variant="dots" :announce="false"` | 0.059 ms | 2026-10-14 |
| main | `<tk:main>x</tk:main>` | 0.03 ms | 2026-10-14 |
| menu | `<tk:menu.radio.group>` with 2 items | 1.150 ms | 2026-11-19 |
| menu | `<tk:menu.submenu>` with 1 item | 0.682 ms | 2026-11-19 |
| menu | `<tk:menu>` with 3 items | 0.738 ms | 2026-11-19 |
| modal | `<tk:modal name title>x</tk:modal>` | 0.766 ms | 2026-11-19 |
| modal | `<tk:modal.confirm>` with trigger | 1.485 ms | 2026-11-19 |
| money | `<tk:money name="p" currency="BRL" />` | 0.576 ms | 2026-11-30 |
| nav | `<tk:nav :items>` with 3 items + indicator | 0.631 ms | 2026-10-14 |
| notification | `<tk:notification :items>` with 2 items (dropdown, tabs) | 2.742 ms | 2026-10-14 |
| otp | `<tk:otp name="code" />` (6 boxes) | 2.246 ms | 2026-11-30 |
| otp | `format="999-999"` (2 groups) | 2.582 ms | 2026-11-30 |
| page | `<tk:page :menu>` with 2 items (nav + select) | 0.826 ms | 2026-10-14 |
| page | `<tk:page.error code="404" />` | 0.472 ms | 2026-10-14 |
| page | `<tk:page.header title subtitle :breadcrumbs>` with 2 crumbs and a button in `actions` | 1.33 ms | 2026-12-17 |
| pagination | LengthAwarePaginator, 95 items, page 5 (10 page links) | 3.684 ms | 2026-10-14 |
| password | `<tk:password />` (viewable button) | 0.73 ms | 2026-10-14 |
| phone | `:countries` with 2 | 0.73 ms | 2026-11-30 |
| phone | all 239 countries | 1.47 ms | 2026-11-30 |
| popover | `<tk:popover>x</tk:popover>` | 0.073 ms | 2026-11-19 |
| pretty-print-json | `<tk:pretty-print-json :data>` | 0.278 ms | 2026-10-14 |
| preview | `:rtl="false"` | 0.990 ms | 2026-11-19 |
| preview | `<tk:preview><tk:badge>New</tk:badge></tk:preview>` (captured source, tk:code, rtl button) | 1.250 ms | 2026-11-19 |
| progress | `:value` with `thresholds` (two limits) | 0.227 ms | 2026-11-27 |
| progress | `<tk:progress value="40" />` | 0.210 ms | 2026-11-16 |
| progress | `<tk:progress variable="p" />` | 0.209 ms | 2026-11-16 |
| progress | `variable` with `thresholds` (two limits) | 0.264 ms | 2026-11-27 |
| quill | `<tk:quill name="body" label="Body" />` | 0.558 ms | 2026-11-30 |
| radio | `<tk:radio name="a" label="A" />` | 0.33 ms | 2026-10-14 |
| radio | `<tk:radio.group name="c" :options>` with 3 items | 1.34 ms (~0.4 ms per item) | 2026-10-14 |
| range | `name label` (two number inputs) | 1.34 ms | 2026-11-27 |
| rating | `readonly` with a half star | 0.235 ms | 2026-11-27 |
| rating | field with 5 stars | 0.94 ms | 2026-11-27 |
| section | `<tk:section title subtitle>x</tk:section>` | 0.383 ms | 2026-10-14 |
| select | `<tk:select :options>` with 3 options | 0.585 ms | 2026-11-19 |
| separator | `<tk:separator />` | 0.019 ms | 2026-10-14 |
| separator | `label="or"` | 0.025 ms | 2026-10-14 |
| sidebar | `<tk:sidebar sticky stashable>x</tk:sidebar>` (with backdrop) | 0.055 ms | 2026-10-14 |
| sidebar | `<tk:sidebar.toggle />` | 0.270 ms | 2026-10-14 |
| similar | 2 items, `select="useExisting"` (+ 2 buttons) | 2.163 ms | 2026-12-01 |
| similar | 2 items, `value="Food"` (alert + 2 buttons) | 1.448 ms | 2026-12-01 |
| similar | `<tk:similar :items="[]" />` (renders nothing) | 0.027 ms | 2026-12-01 |
| skeleton | `<tk:skeleton.group animate="shimmer">` with circle + 2 lines | 0.09 ms | 2026-10-14 |
| slider | `<tk:slider name="v" />` | 0.345 ms | 2026-10-14 |
| slider | `show-value :ticks` with 3 ticks | 0.891 ms | 2026-10-14 |
| spacer | `<tk:spacer />` | 0.03 ms | 2026-10-14 |
| sparkline | `:values="[3, 5, 2, 8, 6, 9, 7]"` | 0.204 ms (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| sparkline | the same 7 values with `color="green" area` | 0.223 ms (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| status | `<tk:status value title description />` | 0.62 ms | 2026-11-27 |
| status | the same with `trend="+8%"` | 0.85 ms | 2026-11-27 |
| status | the same with `trend="+8%"` and a 7-value `:sparkline` | 2.87 ms (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| stepper | `<tk:stepper :items>` with 3 steps | 0.837 ms | 2026-10-14 |
| submit | `<tk:submit />` (with loading indicator) | 0.29 ms | 2026-10-14 |
| switch | `<tk:switch name label />` | 0.315 ms | 2026-10-14 |
| switch | `<tk:switch.all />` | 0.332 ms | 2026-10-14 |
| switch | `label-on label-off` | 0.438 ms | 2026-10-14 |
| tab | `<tk:tab.group>` with 3 tabs and 3 panels | 0.974 ms | 2026-11-19 |
| table | 3 rows x 1 col (plus id) | 0.685 ms | 2026-11-19 |
| table | `tree` with 2 rows, one with a child | 1.08 ms | 2026-11-27 |
| table | same with row-selection toggleable resizable draggable pinnable | 2.038 ms | 2026-11-19 |
| table.columns-menu | toggleable 1-col table with toolbar and button.menu, minus the same without the menu | +3.16 ms (10.86 - 7.71) (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| table.toolbar | `searchable` in a 1-row 1-col table, minus the table alone | +2.45 ms (5.90 - 3.45) (busy machine, ~2.9x high: the status `trend` row read 2.50 ms in the same run) | 2026-12-29 |
| terms | `<tk:terms.acceptance name terms-of-service privacy-policy />` | 0.371 ms | 2026-10-14 |
| text | `<tk:text>Hello</tk:text>` | 0.16 ms | 2026-11-17 |
| textarea | `<tk:textarea name="bio" label="Bio" />` | 0.358 ms | 2026-10-14 |
| textarea | `maxlength="100" rows="2" max-rows="6" copyable` | 0.837 ms | 2026-10-14 |
| time | `<tk:time :value="now()->subHours(3)" />` | 0.113 ms | 2026-10-14 |
| time-picker | `<tk:time-picker name="t" label="Start" />` | 1.058 ms | 2026-11-19 |
| time-picker | browser: Alpine init per instance, `wire:model`, 50 instances (`measureInit`) | 1.8 ms (17.0 ms before the list waited for the first open) | 2027-01-01 |
| timeline | `:items` with 3 events (icon, time, description) | 1.36 ms | 2026-11-27 |
| tinymce | `<tk:tinymce name="body" label="Body" />` | 0.492 ms | 2026-11-30 |
| tiptap | `<tk:tiptap name="body" label="Body" />` | 11.673 ms (toolbar="none": 11.906 ms) | 2026-11-30 |
| toast | `<tk:toast />` (once per page; 6 position templates) | 3.884 ms | 2026-11-19 |
| toc | `:label="false"` | 0.077 ms | 2026-11-19 |
| toc | `<tk:toc />` | 0.220 ms | 2026-11-19 |
| toggle | `<tk:toggle name="a" icon="mdi:star">Bold</tk:toggle>` | 0.333 ms | 2026-11-12 |
| toggle | `icon="mdi:star" tooltip="Bold"` (icon-only) | 0.302 ms | 2026-11-12 |
| transition | `<tk:transition animation="fade">x</tk:transition>` | 0.031 ms | 2026-10-14 |
| tree | `<tk:tree label="Files">` with 6 `tree.item` (Usage example; machine under load) | 5.5 ms (~0.9 ms per item) | 2026-12-29 |
| tree | Browser, 500 checkable items from `items` (50 branches × 9 leaves), `measureInit` | ~72 ms best (~89 ms before the stylesheet change, same load) | 2026-12-29 |
| tree | `name="p" checkable :items` with 3 items | 4.0 ms | 2026-12-29 |
| upload | `<tk:upload name="f" label="File" />` (dropzone, tile template, preview modal) | 4.976 ms | 2026-11-19 |
| upload | `multiple variant="list"` | 4.594 ms | 2026-11-19 |
| upload | `variant="document" label` | 3.99 ms | 2026-11-27 |
| upload | `variant="inline"` | 3.29 ms | 2026-11-27 |
