# Cookie banner

A banner fixed at the bottom of the window that asks the visitor to accept or reject cookies, for apps that use Google Analytics or Tag Manager with Consent Mode ([`tk:google.consent`](google.md)). It does not block the page: the visitor can keep reading and scrolling, and it goes away once they choose.

## Usage

```blade
<tk:cookie-banner policy="/privacy" />
```

A white box at the bottom of the window with "We use cookies to measure traffic and improve your experience.", a "Privacy Policy" link to `/privacy`, and Reject and Accept buttons. Accept calls `$tk.consent('granted')`, Reject `$tk.consent('denied')`; either one stores the choice and hides the banner, which stays hidden on the next pages. Every default text is translated. With no gtag or GTM id configured (`config('services.google.gtag')`, `config('services.google.gtm')`) it renders nothing.

Place it once in the layout, next to the other `<body>` content. [`tk:html`](../guides/html.md) adds `tk:google.consent` in the `<head>` when there is a gtag or GTM id; in a layout of your own, write `<tk:google.consent />` before the Google tags.

### Your own texts

```blade
<tk:cookie-banner
    label="Cookies"
    message="We use cookies to see which pages are read the most."
    policy="/privacy"
    policy-label="How we use your data"
    accept="Allow"
    reject="Only necessary"
/>
```

`message` replaces the text, `policy-label` the text of the link, `accept` and `reject` the labels of the buttons and `label` the name screen readers announce for the banner.

### Your own link and buttons

```blade
<tk:cookie-banner>
    <x-slot:policy>
        <tk:link
            href="/privacy"
            label="Privacy"
        />
        and
        <tk:link
            href="/terms"
            label="Terms"
        />
    </x-slot:policy>
    <x-slot:reject>
        <tk:button
            size="sm"
            variant="outline"
            x-on:click="$tk.consent('denied')"
            label="No, thanks"
        />
    </x-slot:reject>
</tk:cookie-banner>
```

`policy`, `accept` and `reject` also take a slot, which takes the place of the link or the button. A button of your own records the choice itself, with `$tk.consent('granted')` or `$tk.consent('denied')`; the banner hides once it is called.

### Reopening the banner

```blade
<tk:cookie-banner policy="/privacy" />

<footer>
    <tk:button
        size="sm"
        variant="ghost"
        x-data
        x-on:click="$dispatch('tallkit:consent-open')"
        label="Cookie preferences"
    />
</footer>
```

The banner shows again on `tallkit:consent-open` at the document, here from a footer button (the event bubbles up from it), so the visitor can change their choice. Until they pick again, Google keeps the choice already stored.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `message` | string \| slot | We use cookies to measure traffic and improve your experience. | The text of the banner. |
| `policy` | string \| slot | `null` | The URL of the privacy policy, shown as a link after the text, or a slot that takes the place of the link. |
| `policyLabel` | string | `Privacy Policy` | The text of the policy link. |
| `accept` | string \| slot | `Accept` | The label of the accept button, or a slot that takes its place. `false` or `''` leaves it out. |
| `reject` | string \| slot | `Reject` | The label of the reject button, or a slot that takes its place. `false` or `''` leaves it out. |
| `label` | string | `Cookie consent` | The accessible name of the banner. |
| `gtag` | string \| bool | `true` | The gtag id; `true` reads `config('services.google.gtag')`. |
| `gtm` | string \| bool | `true` | The GTM id; `true` reads `config('services.google.gtm')`. The banner renders only when `gtag` or `gtm` has an id. |

## Slots

| Slot | Description |
|------|-------------|
| default | Content after the text, before the policy link. |
| `message` | Replaces the text. |
| `policy` | Replaces the policy link. |
| `accept` | Replaces the accept button. |
| `reject` | Replaces the reject button. |

## Events

The banner listens to these events on the document; it dispatches none of its own.

| Tag | Event | Detail | Effect |
|-----|-------|--------|--------|
| `document` | `tallkit:consent` | `{ state }` | Dispatched by `tallkit.consent()`; hides the banner. |
| `document` | `tallkit:consent-open` | | Shows the banner again. |

With Alpine, to run code once the visitor chose:

```blade
<div
    x-data="{ choice: $tk.consent.state() }"
    x-on:tallkit:consent.document="choice = $event.detail.state"
>
    <span x-text="choice ?? 'not asked yet'"></span>
</div>
```

With Livewire:

```blade
<div x-on:tallkit:consent.document="$wire.consentChanged($event.detail.state)">
    <tk:cookie-banner />
</div>
```

## Customization

`class` and the other attributes go to the `<section>`; its classes merge with the defaults, so `class="bottom-auto top-4"` moves it to the top.

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `message:` | `tk:text` | The paragraph with the text and the link. |
| `policy:` | `tk:link` | The policy link. |
| `actions:` | `div` | The box around the buttons. |
| `accept:` | `tk:button` | The accept button. |
| `reject:` | `tk:button` | The reject button. |

```blade
<tk:cookie-banner
    class="max-w-xl"
    policy="/privacy"
    policy:target="_blank"
    reject:variant="outline"
/>
```

## Accessibility

The banner is a `<section>` named by `label`, so screen readers list it as a region. It is not a dialog: it takes no focus, traps nothing and leaves the page usable, and its buttons are reached with Tab like any other.

## Behavior notes

- It is hidden (`x-cloak`) until Alpine reads the stored choice, so a visitor who already chose never sees it flash.
- It shows only while `$tk.consent.state()` is `null`, which also holds when `localStorage` is blocked: the banner then asks on every page.
- With `gtag` or `gtm` set to an id, that id alone makes it render, whatever the config has; `false` ignores the config for that tag.

## Related

- [Google](google.md): `tk:google.consent` and `tallkit.consent()`, which the banner calls.
- [Html](../guides/html.md): the page shell, which adds Consent Mode when there is a gtag or GTM id.
