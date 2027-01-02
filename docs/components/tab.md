# Tab

Tabs that switch between panels of content on the same page: a row (or column) of tab buttons, and one visible panel at a time. The selected tab can be bound to Livewire or Alpine.

```
tk:tab.group
├── tk:tab.tabs
│   └── tk:tab ...
└── tk:tab.panels
    └── tk:tab.panel ...
```

## Usage

```blade
<tk:tab.group>
    <tk:tab.tabs>
        <tk:tab
            name="profile"
            label="Profile"
        />
        <tk:tab
            name="billing"
            label="Billing"
            badge="2"
        />
        <tk:tab
            name="team"
            label="Team"
        />
    </tk:tab.tabs>

    <tk:tab.panels>
        <tk:tab.panel name="profile">Profile settings</tk:tab.panel>
        <tk:tab.panel name="billing">Billing settings</tk:tab.panel>
        <tk:tab.panel name="team">Team settings</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>
```

Three tabs over a panel. Profile starts selected and its panel is shown; clicking Billing, or moving to it with the arrow keys, shows the billing panel instead. A tab and a panel are paired by `name`.

### Bound to Livewire

```blade
<tk:tab.group wire:model="section">
    <tk:tab.tabs>
        <tk:tab
            name="profile"
            label="Profile"
        />
        <tk:tab
            name="billing"
            label="Billing"
        />
        <tk:tab
            name="team"
            label="Team"
        />
    </tk:tab.tabs>

    <tk:tab.panels>
        <tk:tab.panel name="profile">Profile settings</tk:tab.panel>
        <tk:tab.panel name="billing">Billing settings</tk:tab.panel>
        <tk:tab.panel name="team">Team settings</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>
```

```php live
public string $section = 'billing';
```

The group opens on the tab named by `$section`, and selecting another tab sets it, e.g. to `'team'`. Without a bound value (`null` or `''`), `selected` on a tab picks the initial one; without either, the first tab, and its name is written back to `$section`.

### Bound to Alpine

```blade
<div
    x-data="{ plan: 'monthly' }"
    class="grid gap-4"
>
    <tk:tab.group
        x-model="plan"
        variant="segmented"
    >
        <tk:tab.tabs>
            <tk:tab
                name="monthly"
                label="Monthly"
            />
            <tk:tab
                name="yearly"
                label="Yearly"
            />
        </tk:tab.tabs>

        <tk:tab.panels>
            <tk:tab.panel name="monthly">$19 per month.</tk:tab.panel>
            <tk:tab.panel name="yearly">$190 per year, two months free.</tk:tab.panel>
        </tk:tab.panels>
    </tk:tab.group>

    <div>
        <tk:button
            size="sm"
            variant="outline"
            x-on:click="plan = 'yearly'"
            label="Switch to yearly"
        />
    </div>
</div>
```

`x-model` binds the selected tab to Alpine state, so other controls can switch it: the button selects Yearly and shows its panel.

### Styles and orientation

```blade
<tk:tab.group variant="segmented">
    <tk:tab.tabs>
        <tk:tab
            name="monthly"
            label="Monthly"
        />
        <tk:tab
            name="yearly"
            label="Yearly"
        />
    </tk:tab.tabs>

    <tk:tab.panels>
        <tk:tab.panel name="monthly">$12 per month.</tk:tab.panel>
        <tk:tab.panel name="yearly">$120 per year, two months free.</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>

<tk:tab.group variant="line">
    <tk:tab.tabs>
        <tk:tab
            name="overview"
            label="Overview"
        />
        <tk:tab
            name="activity"
            label="Activity"
        />
    </tk:tab.tabs>

    <tk:tab.panels>
        <tk:tab.panel name="overview">3 open issues, 12 closed this week.</tk:tab.panel>
        <tk:tab.panel name="activity">Ana closed "Fix the login redirect".</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>

<tk:tab.group
    orientation="vertical"
    variant="pills"
>
    <tk:tab.tabs>
        <tk:tab
            name="general"
            label="General"
        />
        <tk:tab
            name="security"
            label="Security"
        />
        <tk:tab
            name="notifications"
            label="Notifications"
        />
    </tk:tab.tabs>

    <tk:tab.panels>
        <tk:tab.panel name="general">Name, language and time zone.</tk:tab.panel>
        <tk:tab.panel name="security">Password and two-factor authentication.</tk:tab.panel>
        <tk:tab.panel name="notifications">Emails about new comments and mentions.</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>
```

`segmented` puts the tabs in a gray pill with the selected one raised in white; `line` underlines the selected tab; `pills` makes rounded tabs, filled when selected. `vertical` stacks the tabs in a column beside the panels, moved with the up and down arrows.

### Colors

```blade
<tk:tab.group
    variant="line"
    color="blue"
>
    <tk:tab.tabs>
        <tk:tab
            name="profile"
            label="Profile"
        />
        <tk:tab
            name="billing"
            label="Billing"
        />
    </tk:tab.tabs>

    <tk:tab.panels>
        <tk:tab.panel name="profile">Name, email and photo.</tk:tab.panel>
        <tk:tab.panel name="billing">Plan, invoices and payment method.</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>
```

`color` takes a palette name or `accent` and colors only the selected tab: the line and the text with `line`, the text with `segmented`, the background with `pills` and the default tabs. Without it the selected tab is dark in light mode and white in dark mode.

### Sizes

```blade
@foreach (['xs', 'sm', 'lg'] as $size)
    <tk:tab.group
        :$size
        variant="segmented"
    >
        <tk:tab.tabs>
            <tk:tab
                name="day"
                label="Day"
            />
            <tk:tab
                name="week"
                label="Week"
            />
            <tk:tab
                name="month"
                label="Month"
            />
        </tk:tab.tabs>
    </tk:tab.group>
@endforeach
```

`size` goes from `xs` to `3xl` and is inherited by the tabs.

### Icons, disabled and selected

```blade
<tk:tab.group variant="line">
    <tk:tab.tabs>
        <tk:tab
            name="inbox"
            icon="mdi:inbox"
            label="Inbox"
            badge="12"
        />
        <tk:tab
            name="starred"
            icon="mdi:star"
            label="Starred"
            selected
        />
        <tk:tab
            name="spam"
            icon="mdi:alert-octagon"
            label="Spam"
            disabled
        />
    </tk:tab.tabs>

    <tk:tab.panels>
        <tk:tab.panel name="inbox">12 unread messages.</tk:tab.panel>
        <tk:tab.panel
            name="starred"
            selected
        >
            3 starred messages.
        </tk:tab.panel>
        <tk:tab.panel name="spam">Nothing here.</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>
```

Tabs take the element props (`icon`, `suffix`...). `selected` picks Starred as the initial tab, and on its panel shows it before the script starts; `disabled` skips Spam, with the mouse and the arrow keys.

## Props

### `tk:tab.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `variant` | string | boxed | `line`, `pills`, `segmented`, or the default tabs with a border joining the selected one to the panel. Inherited by the tabs. |
| `color` | string | `null` | Colors the selected tab: a palette name (`blue`, `red`...), `accent` or `inverse`. In `line` it colors the line and the text, in `segmented` the text, in `pills` and the default the background. Inherited by the tabs. |
| `orientation` | string | `horizontal` | `vertical` stacks the tabs in a column. |
| `selectFirst` | bool | `true` | Selects the first tab when nothing else is selected. `false` starts with no panel shown. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Inherited by the tabs. |

`wire:model` and `x-model` bind the `name` of the selected tab.

### `tk:tab`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | generated | Pairs the tab with the panel of the same name, and is the bound value. |
| `label` | string \| slot | `null` | The tab text, translated. |
| `badge` | string \| slot | `null` | A badge after the label. |
| `selected` | bool | `false` | Selects the tab at first, when there is no bound value. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `suffix`...) and `disabled`, which skips the tab.

### `tk:tab.panel`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | The tab it belongs to. |
| `selected` | bool | `false` | Shows the panel before the script starts, to avoid a flash of the wrong one, and selects its tab when no tab has `selected` and there is no bound value. |

`tk:tab.tabs` takes `size`, `variant` and `orientation` from the group; `tk:tab.panels` only wraps its children.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:tab.group` | default | The tabs and the panels. |
| `tk:tab.tabs` | default | The tabs. |
| `tk:tab.panels` | default | The panels. |
| `tk:tab` | default | The tab content, in place of `label`. |
| `tk:tab.panel` | default | The panel content. |

## Events

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:tab.group` | `changed` | `{ name }` | The user selected another tab. Dispatched on the group; does not bubble. |

```blade
<tk:tab.group x-on:changed="$wire.loadTab($event.detail.name)">
    <tk:tab.tabs>
        <tk:tab
            name="profile"
            label="Profile"
        />
        <tk:tab
            name="billing"
            label="Billing"
        />
    </tk:tab.tabs>
    <tk:tab.panels>
        <tk:tab.panel name="profile">Your name and photo.</tk:tab.panel>
        <tk:tab.panel name="billing">Your plan and invoices.</tk:tab.panel>
    </tk:tab.panels>
</tk:tab.group>
```

## Customization

Classes and attributes on each tag go to its element. `tk:tab.tabs` is inside a horizontally scrollable wrapper, reached with `scrollable:`.

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `scrollable:` | `tk:tab.tabs` | The scrollable wrapper around the tab list. |

```blade
<tk:tab.tabs
    class="gap-4"
    scrollable:class="-mx-4 px-4"
>
    <tk:tab
        name="profile"
        label="Profile"
    />
    <tk:tab
        name="billing"
        label="Billing"
    />
</tk:tab.tabs>
```

## Accessibility

Follows the WAI-ARIA tabs pattern with automatic activation: `role="tablist"` with `aria-orientation`, tabs with `role="tab"`, `aria-selected` and `aria-controls` (set only when the tab's panel is on the page, so tabs used without panels point nowhere), and panels with `role="tabpanel"` labelled by their tab. Only the selected tab is in the tab order, and the selected panel is focusable.

| Key | Action |
|-----|--------|
| Arrow Right / Arrow Left | Moves to and selects the next / previous tab, wrapping around and skipping disabled ones. Reversed in right-to-left pages. |
| Arrow Down / Arrow Up | The same, with `orientation="vertical"`. |
| Home / End | Moves to and selects the first / last tab. |
| Tab | Moves from the selected tab into its panel. |

## Behavior notes

- Do not set `id` on a tab or a panel: the ids are generated from `name` to link them, and a custom one breaks the link.
- The group has `wire:ignore.self`: a Livewire update keeps the selected tab.
- Nested tab groups are independent: the keys and the selection of one do not reach the other.

## Related

- [Nav](nav.md): links that go to other pages.
- [Accordion](accordion.md): sections that open in place, several at once.
- [Stepper](stepper.md): the steps of a process.
