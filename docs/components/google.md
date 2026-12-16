# Google

Tags for Google services in the page `<head>`: Google Fonts, Google Analytics (gtag.js), Google Tag Manager and Consent Mode. [`tk:html`](../guides/html.md) already places them from its props, so most apps never write these tags; use them directly in a layout of your own.

```
tk:google.fonts
tk:google.gtag
tk:google.gtm
tk:google.consent
```

## Usage

```blade
<head>
    <tk:google.fonts
        :families="['Inter:wght@400;600', 'JetBrains+Mono']"
        display="swap"
    />
    <tk:google.consent />
    <tk:google.gtag />
</head>
```

The fonts stylesheet is added by a small script, so it does not block the first paint, with `dns-prefetch` and `preconnect` hints for Google's font servers. The consent tag sets every Google consent signal to denied until the user decides. The gtag tag loads Google Analytics with the id from `config('services.google.gtag')`; with no id configured it renders nothing.

### Google Tag Manager

```blade
<head>
    <tk:google.consent />
    <tk:google.gtm id="GTM-XXXXXXX" />
</head>
<body>
    <tk:google.gtm
        id="GTM-XXXXXXX"
        noscript
    />
    ...
</body>
```

The first loads the container script in the `<head>`; the second is the `<noscript>` iframe Google asks for right after `<body>` opens. Without `id`, both read `config('services.google.gtm')`.

### Recording the user's consent

```blade
<tk:button
    x-on:click="$tallkit.consent('granted')"
    label="Accept cookies"
/>
<tk:button
    x-on:click="$tallkit.consent('denied')"
    label="Reject"
/>
```

`consent()` updates Google's consent signals, stores the choice in the browser, pushes the `tallkit_consent` event to the `dataLayer` (for a Google Tag Manager trigger) and dispatches `tallkit:consent` on the document with `{ state, categories }`. On the next pages `tk:google.consent` reads the stored choice and applies it before any Google tag runs, so the banner does not have to ask again: `tallkit.consent.state()` returns `'granted'`, `'denied'`, `'partial'` (see below) or `null` (not asked yet), as in `x-show="! $tk.consent.state()"`.

### Consent per category

```blade
<tk:button
    x-on:click="$tallkit.consent({ analytics: 'granted', ads: 'denied' })"
    label="Statistics only"
/>
<p
    x-data="{ analytics: $tk.consent.state('analytics') }"
    x-on:tallkit:consent.document="analytics = $event.detail.categories.analytics ?? null"
    x-text="'Analytics: ' + (analytics ?? 'not asked')"
></p>
```

Pass an object to choose per category: `analytics` sets `analytics_storage`, `ads` sets `ad_storage`, `ad_user_data` and `ad_personalization`. Only the categories in the object are updated; the others keep their earlier choice, or the denied default. Each category is stored, and `tallkit.consent.state('analytics')` returns its choice or `null`. With no category, `state()` returns `'granted'` or `'denied'` when both categories agree and `'partial'` when they differ (a category never chosen counts as denied).

### Cookie banner

```blade
<div
    x-data="{ asked: $tk.consent.state() !== null, opener: null }"
    x-show="! asked"
    x-on:tallkit:consent.document="asked = true; opener?.focus(); opener = null"
    x-on:tallkit:consent-open.document="opener = document.activeElement; asked = false; $nextTick(() => $el.querySelector('button')?.focus())"
    x-on:keydown.escape="asked = $tk.consent.state() !== null; asked && opener?.focus()"
    class="flex flex-wrap items-center gap-3 rounded-lg bg-white p-4 shadow-lg ring-1 ring-zinc-200 dark:bg-zinc-800 dark:ring-white/10"
>
    <p class="min-w-48 flex-1 text-sm text-zinc-600 dark:text-zinc-300">We use cookies to measure traffic and improve the store.</p>
    <tk:button
        size="sm"
        variant="ghost"
        x-on:click="$tallkit.consent('denied')"
        label="Reject"
    />
    <tk:button
        size="sm"
        variant="primary"
        x-on:click="$tallkit.consent('granted')"
        label="Accept"
    />
</div>
```

A banner that shows only while `$tk.consent.state()` is `null` and hides itself on `tallkit:consent`, once the user picks either button. On the next pages the stored choice is applied before any Google tag runs and the banner stays hidden. It shows again on `tallkit:consent-open`, so the user can change their choice (see below), and takes the focus, which would otherwise stay on the button that opened it; Escape then hides it and keeps the stored choice. Once it hides, by a choice or by Escape, the focus goes back to that button. In a layout it usually sits at the bottom of the window, with `fixed inset-x-4 bottom-4 z-50`.

### Changing the choice later

```blade
<tk:button
    variant="ghost"
    size="sm"
    x-on:click="$tallkit.consent.open()"
    label="Cookie preferences"
/>
```

Privacy laws such as the LGPD and the GDPR expect a way to change the choice later, usually a link in the footer. `tallkit.consent.open()` dispatches `tallkit:consent-open` on the document with `{ state }`, the stored choice, which the banner above listens to. It changes nothing else: Google's signals and `consent.state()` keep the last choice until the user picks again with `consent()`. To withdraw consent at once instead, call `$tallkit.consent('denied')`.

### Fonts with a stylesheet link

```blade
<tk:google.fonts
    families="https://fonts.googleapis.com/css2?family=Inter&display=swap"
    use-stylesheet
/>
```

`families` also takes a full Google Fonts URL. `use-stylesheet` writes a plain `<link rel="stylesheet">` instead of the script, for pages with a strict Content Security Policy or no JavaScript.

## Props

### `tk:google.fonts`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `families` | array \| string | `null` | The families, as in the Google Fonts URL (`Inter:wght@400;700`), or a full Google Fonts URL. |
| `display` | string | `null` | The `font-display` value (`swap`, `optional`...). With `preload` and no `display`, `swap`. |
| `prefetch` | bool | `true` | Adds a `dns-prefetch` hint for the font files. |
| `preconnect` | bool | `true` | Adds `preconnect` hints for both Google font servers. |
| `preload` | bool | `false` | Adds a `preload` hint for the stylesheet. |
| `useStylesheet` | bool | `false` | Writes a `<link rel="stylesheet">` in place of the script that adds it. |
| `noscript` | bool | `false` | Renders only a `<noscript>` with the stylesheet link, for the `<body>`. |
| `nonce` | string | `null` | The CSP nonce for the script. |

### `tk:google.gtag`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `id` | string \| bool | `true` | The measurement id (`G-XXXXXXX`). `true` reads `config('services.google.gtag')`; with no id nothing is rendered. |
| `nonce` | string | `null` | The CSP nonce for the scripts. |

### `tk:google.gtm`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `id` | string \| bool | `true` | The container id (`GTM-XXXXXXX`). `true` reads `config('services.google.gtm')`; with no id nothing is rendered. |
| `noscript` | bool | `false` | Renders the `<noscript>` iframe in place of the script. |
| `nonce` | string | `null` | The CSP nonce for the script. |

### `tk:google.consent`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `nonce` | string | `null` | The CSP nonce for the script. |

## Events

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `document` | `tallkit:consent` | `{ state, categories }`: `state` is `granted`, `denied` or `partial`, `categories` the stored choice of each category (`{ analytics, ads }`) | `tallkit.consent()` was called. |
| `document` | `tallkit:consent-open` | `{ state }`, `granted`, `denied`, `partial` or `null` | `tallkit.consent.open()` was called, to show the choice again. |

`tallkit.consent()` also pushes `{ event: 'tallkit_consent', consent_state }` to `window.dataLayer`, after the `consent update` command, with `consent_state` set to `granted`, `denied` or `partial`. Google Tag Manager does not see DOM events: to fire a tag right after the visitor answers, use a Custom Event trigger on `tallkit_consent` (with a Data Layer Variable for `consent_state` to tell the two answers apart).

With Alpine:

```blade
<div
    x-data="{ asked: true }"
    x-on:tallkit:consent.document="asked = false"
>
    ...
</div>
```

## Behavior notes

- `tk:google.consent` must come before `tk:google.gtag` and `tk:google.gtm`, so Google reads the default (denied) state before it starts. It renders once per page however many times it is written.
- The consent defaults deny ad storage, ad user data, ad personalization and analytics storage, and wait 500 ms for an update. `consent()` and `consent('granted')` grant all four; any other string denies them. In an object, any value but `'granted'` denies its category and unknown keys are ignored.
- The stored choice is kept in `localStorage`, as `granted` or `denied` when every category agrees and as JSON (`{"analytics":"granted","ads":"denied"}`) otherwise; when storage is blocked, the defaults stay denied on each page.
- With `wire:navigate`, Livewire only adds the `<head>` scripts that are not on the page yet, so `tk:google.consent`, `tk:google.gtag` and `tk:google.gtm` do not run again: the loaded container and the consent state stay as they are, and navigating does not send a page view by itself. Count those page views with a History Change trigger in Google Tag Manager, or with gtag's enhanced measurement ("Page changes based on browser history events", on by default in GA4).
- Without `families`, `tk:google.fonts` requests a URL with no family; always pass at least one.

## Related

- [Html](../guides/html.md): the page shell, which places these tags from its `googleFonts`, `gtag`, `gtm` and `consent` props.
