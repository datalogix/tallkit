# Loadable

A container with four states, loading, done, empty and failed, that shows a spinner, the content, a "Nothing to show" [empty state](empty.md) or an error message for each. The charts, editors and [`tk:fetchable`](fetchable.md) are built on it; use it for content of your own that loads in the browser.

## Usage

```blade
<tk:loadable x-init="load(async () => { await new Promise((r) => setTimeout(r, 1000)) })">
    <p>Loaded!</p>
</tk:loadable>
```

A spinner for one second, then "Loaded!". `load(callback)` shows the spinner, runs the callback, and shows the content when it finishes, or the error message with the error's text when it throws. `load(callback, true)` loads without the spinner and the `started` event that one time, as `silent` does for every load, and `clear()` shows the empty state.

### Loading data

```blade
<div x-data="{ open: null }">
    <tk:loadable x-init="load(async () => { open = (await (await fetch('/api/orders/summary')).json()).open })">
        <p>Open orders: <strong x-text="open"></strong></p>
    </tk:loadable>
</div>
```

`/api/orders/summary` stands for an endpoint of your app that returns JSON with an `open` count. The callback stores what it fetched in the outer Alpine scope, and the content reads it once loading finishes. A failed request (a network error, or a JSON parse error) shows the error message instead.

### Your own states

```blade
<div x-data="{ items: [], async fetchItems() { this.items = await (await fetch('/api/items')).json() } }">
    <tk:loadable x-init="load(() => fetchItems())">
        <x-slot:loading>
            <tk:skeleton class="h-24" />
        </x-slot:loading>

        <x-slot:error>
            <p>Could not load. <button x-on:click="load(() => fetchItems())">Try again</button></p>
        </x-slot:error>

        <x-slot:empty>
            <p>No items yet.</p>
        </x-slot:empty>

        <ul>
            <template x-for="item in items">
                <li x-text="item.name"></li>
            </template>
        </ul>
    </tk:loadable>
</div>
```

`/api/items` stands for an endpoint of your app that returns a JSON list of items with a `name`. Each named slot replaces the default content of that state: the skeleton while loading, the message with a retry button when the request fails, and "No items yet." after `clear()`.

### Error state

```blade
<tk:loadable x-init="load(async () => { throw new Error('The orders service is unavailable.') })">
    <p>Orders loaded.</p>
</tk:loadable>
```

When the callback throws, the error message shows in place of the content, with the error's text: "The orders service is unavailable.".

### Empty state

```blade
<tk:loadable x-init="clear()">
    <p>Orders loaded.</p>
</tk:loadable>
```

`clear()` shows the empty state, "Nothing to show" by default, instead of the content. Call it when the data came back with nothing in it; the `empty` slot, or `empty:` attributes, change what it says.

### Reloading and silent

```blade
<div x-data="{ rate: 5.12, async refresh() { await new Promise((resolve) => setTimeout(resolve, 800)); this.rate = +(5 + Math.random()).toFixed(2) } }">
    <tk:loadable x-init="load(refresh)">
        <div class="flex flex-wrap items-center gap-2">
            <span>USD/BRL: <strong x-text="rate"></strong></span>
            <tk:button
                size="sm"
                variant="outline"
                x-on:click="load(refresh)"
                label="Reload"
            />
            <tk:button
                size="sm"
                variant="outline"
                x-on:click="load(refresh, true)"
                label="Reload silently"
            />
        </div>
    </tk:loadable>
</div>
```

Reload shows the spinner again while the rate is fetched; `load(callback, true)` reloads that one time without it, keeping the current rate on screen until the new one is ready. `silent` on the tag does the same for every load.

## Props

### `tk:loadable`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `silent` | bool | `false` | Skips the spinner: the previous content stays until the new one is ready. |

`x-data` on the tag replaces the default `loadable` Alpine component with another registered one that provides the same methods, as the chart and editor components do.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:loadable` | default | The content, shown when loading finished. Only its first root element is rendered. |
| `tk:loadable` | `completed` | Replaces the default slot. |
| `tk:loadable` | `loading` | Replaces the spinner. |
| `tk:loadable` | `error` | Replaces the error message. `error` holds the error. |
| `tk:loadable` | `empty` | Replaces the "Nothing to show" empty state, shown after `clear()`. |

## Events

Events are dispatched on the `tk:loadable` element and do not bubble: listen on the tag itself.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:loadable` | `started` | | Loading started (not with `silent`). |
| `tk:loadable` | `completed` | | Loading finished. |
| `tk:loadable` | `failed` | | Loading threw an error. |

With Alpine:

```blade
<div x-data="{ ready: false }">
    <tk:loadable
        x-init="load(async () => { await new Promise((r) => setTimeout(r, 1000)) })"
        x-on:completed="ready = true"
    >
        <p>Loaded!</p>
    </tk:loadable>
    <p x-show="ready">Ready.</p>
</div>
```

Calling a Livewire action:

```blade
<tk:loadable
    x-init="load(async () => { throw new Error('The orders service is unavailable.') })"
    x-on:failed="$wire.reportError()"
>
    <p>Orders loaded.</p>
</tk:loadable>
```

## Customization

Classes and attributes go to the wrapper `<div>`. To reach the default states, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `loading:` | `tk:loadable` | The spinner ([`tk:loading`](loading.md)): `loading:variant="dots"`. |
| `error:` | `tk:loadable` | The error message ([`tk:error`](error.md)). |
| `empty:` | `tk:loadable` | The "Nothing to show" [`tk:empty`](empty.md) (`empty:title="No data"`, `empty:icon="mdi:chart-line"`). |

```blade
<tk:loadable
    x-init="load(async () => { await new Promise((r) => setTimeout(r, 1000)) })"
    class="min-h-32"
    loading:variant="dots"
    loading:class="mx-auto"
>
    <p>Loaded!</p>
</tk:loadable>
```

## Accessibility

The spinner and the error message are polite live regions, so the start and the failure of loading are announced.

## Behavior notes

- Each state is rendered with `x-if`: the content does not exist in the page until loading finishes, so Alpine expressions inside it can read data the callback set.
- Only the first root element of each slot is rendered; wrap several elements in one.
- A new `load()` cancels the result of the previous one: only the last finishes the loading.
- The wrapper has `wire:ignore`: a Livewire update does not touch what was loaded.

## Related

- [Fetchable](fetchable.md): loads a URL and shows the response, built on this tag.
- [Loading](loading.md): the spinner alone.
- [Chart](chart.md): charts that load their library through this tag.
