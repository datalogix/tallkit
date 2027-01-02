# Introduction

More than 120 Blade components for Laravel apps on the TALL stack (Tailwind, Alpine.js, Laravel, Livewire): layout, navigation, forms, data display, charts and editors, usable with or without Livewire.

## What it solves

A form field in a Laravel app is more than an `<input>`: a label tied to it by `for`, the validation message under it, the value the user typed before a failed submit, the `wire:model` binding, the red state and `aria-invalid` while it has an error, and the same look in light and dark mode. Written by hand, each field repeats all of it. With TALLKit it is one tag:

```blade
<tk:input
    name="email"
    label="Email"
/>
```

That tag renders:

- a `<label>` tied to the input, and `type="email"` guessed from the name;
- the first validation message for `email`, from the page's `$errors`, with `aria-invalid="true"` and `aria-describedby` pointing at it, so screen readers read the error with the field;
- outside Livewire, the value of `old('email')` after a redirect back with errors;
- inside a Livewire component that has a public `$email` property, the `wire:model` binding to it, without writing `wire:model`;
- the colors of both modes, switched by the `dark` class that [`tk:appearance`](../components/appearance.md) sets before the page paints.

The other components work the same way: a [`tk:button`](../components/button.md) with `wire:click` shows a spinner while its request runs, a [`tk:modal`](../components/modal.md) keeps the focus inside while it is open and gives it back when it closes, a [`tk:table`](../components/table.md) sorts through the URL and paginates inside Livewire without a reload. The labels and texts are translated, and the package ships English and Brazilian Portuguese.

## Example

```blade
<tk:card
    title="Invite a teammate"
    subtitle="They will get an email with a link."
>
    <tk:form wire:submit="invite">
        <tk:input
            wire:model="email"
            label="Email"
            icon="mdi:email-outline"
        />
        <tk:select
            wire:model="role"
            label="Role"
            :options="['member' => 'Member', 'admin' => 'Admin']"
        />
        <tk:submit
            label="Send invite"
            icon="mdi:send"
        />
    </tk:form>
</tk:card>
```

```php live
public string $email = '';

public string $role = 'member';

public array $invited = [];

public function invite(): void
{
    $this->validate(['email' => 'required|email', 'role' => 'required|in:member,admin']);

    $this->invited[] = $this->email;
    $this->reset('email');

    $this->toast()->success('Invite sent.');
}
```

A card with a title and a subtitle, an Email field with an envelope icon, a Role select and a full-width submit button. Submitting with an empty email shows the message under the field, moves the focus to it and shows an error toast; a valid one adds the address to `$invited`, empties the field and shows a success toast.

## Requirements

- PHP 8.2 or later
- Laravel 12.14 or later, or Laravel 13
- Tailwind CSS 4
- Alpine.js 3 with the collapse, focus, persist, resize, mask and sort plugins. Livewire's Alpine has them; without Alpine on the page, the package loads them itself.

Optional, only for the features that use them:

| Package | Needed for |
|---------|------------|
| [Livewire](https://livewire.laravel.com/) 4.4.14 or later | `wire:model` on the fields, uploads, toasts and modals opened from components, notifications and `DateRange` properties. Older versions conflict with the package: 4.3.0 to 4.4.7 have a [security advisory](https://github.com/advisories/GHSA-mhf7-xp6r-6qrc), and 4.3.2 to 4.4.13 [another one](https://github.com/advisories/GHSA-cj62-77f8-5j8p). |
| [livewire/blaze](https://github.com/livewire/blaze) | Faster rendering: the components compile with it when it is installed ([Configuration](configuration.md#blaze)). |
| The `intl` PHP extension | Numbers in the app's locale and the country names of [`tk:phone`](../components/phone.md). Without it, numbers use the separators of `tallkit.number`, else `.` and `,` ([PHP helpers](../guides/php.md)). |
| [Laravel Echo](https://laravel.com/docs/broadcasting#client-side-installation) | Notifications that arrive in real time ([Notification](../components/notification.md)). |

The charts, the rich text editors, highlight.js and the calendar load their libraries from a CDN when a page renders them, so there is nothing to install for them; a strict Content Security Policy has to allow those hosts ([Scripts](scripts.md#content-security-policy)).

## The tag syntax

Components are anonymous Blade views registered under the `tk:` tag namespace:

```blade
<tk:button
    variant="primary"
    icon="mdi:check"
>
    Save
</tk:button>

<tk:alert
    type="success"
    title="Done"
>
    Your changes were saved.
</tk:alert>
```

`<tallkit:*>`, `<x-tallkit::*>` (Laravel's own syntax) and `<x-tk::*>` work too, and can be mixed in one view. A dot reaches a sub-component: `<tk:modal.confirm>`, `<tk:table.column>`, `<tk:form.card>`.

### Props

Props are written as attributes. A plain value is a string; with a colon in front of the name, the value is a PHP expression, here the name of the current month in the app's language:

```blade
<tk:badge
    color="green"
    :label="TALLKit::untranslated(now()->translatedFormat('F'))"
    :rounded="true"
/>
```

Props are camelCase in the docs and kebab-case on the tag: `iconTrailing` is written `icon-trailing="mdi:arrow-right"`. A boolean prop written alone is `true` (`<tk:table striped />`), and `:prop="false"` turns one off. Labels, placeholders and the other texts you pass are translated, so `label="Save"` shows "Salvar" in an app whose locale has that translation; a text that is data or already translated, such as the month above, goes in `TALLKit::untranslated()` so it is shown as written ([Configuration](configuration.md#translations)).

### Attributes

Anything that is not a prop goes to the component's main element, as it would on a plain HTML tag: `class`, `id`, `data-*`, `aria-*`, Alpine's `x-*` and Livewire's `wire:*`.

```blade
<tk:button
    wire:click="archive"
    x-on:click="$tallkit.toast().info('Archiving...')"
    class="w-full"
    data-test="archive"
    label="Archive"
/>
```

Your classes win over the component's own: its defaults have no specificity (`:where()`) and conflicting utilities are merged with [tailwind-merge](https://github.com/gehrisandro/tailwind-merge-php), so `class="rounded-full"` replaces the button's rounding instead of fighting it. A class written in a view must be complete for Tailwind to find it: see [Troubleshooting](../reference/troubleshooting.md#a-class-has-no-effect).

### Prefixed attributes

A component is often several elements: a button holds an icon, a badge and a spinner; a field holds a label, the control and the error. An attribute with a prefix goes to that part instead of the main element:

```blade
<tk:button
    icon="mdi:star"
    icon:class="text-yellow-500"
    tooltip="Add to favorites"
    tooltip:position="bottom"
    label="Favorite"
/>
```

`icon:class` styles the icon and `tooltip:position` sets an option of the tooltip. Each component's Customization section lists its prefixes; `submit:label="Save"` on [`tk:form`](../components/form.md) or `popover:class` on [`tk:combobox`](../components/combobox.md) are other examples.

### Slots

Content between the tags is the default slot. Named slots take `<x-slot:name>`; a self-closing tag with `slot="name"` fills that slot too:

```blade
<tk:card title="Team members">
    <x-slot:actions>
        <tk:button
            size="sm"
            icon="mdi:plus"
            label="Invite"
        />
    </x-slot:actions>

    Ana, Bruno and Carla.
</tk:card>

<tk:card title="Projects">
    <tk:button
        slot="actions"
        size="sm"
        variant="ghost"
        label="See all"
    />

    Website redesign and Mobile app.
</tk:card>
```

Many props also accept a slot of the same name, for markup a string can't hold: `label`, `icon`, `badge`, `description`...

### Rules

- Inside a `<tk:...>` tag, only `@class(...)` and `@style(...)` are allowed among the Blade directives. An `@if`, `@disabled` or any other directive inside the tag breaks it: bind the attribute instead (`:disabled="$locked"`), as [Troubleshooting](../reference/troubleshooting.md#a-blade-directive-inside-a-tag-breaks-the-view) shows.
- `{{-- --}}` comments, `@verbatim` and `@php` blocks are left alone, so a `<tk:...>` tag written inside them is not compiled.
- Defaults for every use of a component, as if written on its tag, go in `config('tallkit.defaults')` ([Configuration](configuration.md#config-file)).
- A view of your own in `resources/views/tallkit/`, at the same path as the package's, replaces that component ([Configuration](configuration.md#customizing-the-views)).

## The components

The docs of each component describe its props, slots, events and prefixes, with examples. By category:

- **Layout**: page shells and their parts. [Layout](../components/layout.md) puts a sidebar or a top navigation, the header and the content together; [Html](../guides/html.md) is the whole document, from `<!DOCTYPE html>` with the meta tags, Vite, the dark mode script and the toast area. Also [Page](../components/page.md), [Header](../components/header.md), [Main](../components/main.md), [Section](../components/section.md), [Heading](../components/heading.md) and [Appearance](../components/appearance.md).
- **Navigation**: [Sidebar](../components/sidebar.md), [Nav](../components/nav.md), [Breadcrumb](../components/breadcrumb.md), [Tab](../components/tab.md), [Stepper](../components/stepper.md), [Pagination](../components/pagination.md) and [TOC](../components/toc.md).
- **Actions**: [Button](../components/button.md), [Link](../components/link.md), [Dropdown](../components/dropdown.md), [Menu](../components/menu.md), [Command](../components/command.md) (a command palette) and [Copyable](../components/copyable.md).
- **Forms**: [Form](../components/form.md) wires the submit, the CSRF token, the error summary and the toasts; the controls share the [field props](../guides/shared-props.md#field-props): [Input](../components/input.md), [Textarea](../components/textarea.md), [Select](../components/select.md), [Combobox](../components/combobox.md), [Checkbox](../components/checkbox.md), [Radio](../components/radio.md), [Switch](../components/switch.md), [Date picker](../components/date-picker.md), [Upload](../components/upload.md), [Money](../components/money.md), [Phone](../components/phone.md), [Address](../components/address.md) and more.
- **Data display**: [Table](../components/table.md), [Card](../components/card.md), [List](../components/list.md), [Badge](../components/badge.md), [Avatar](../components/avatar.md), [Status](../components/status.md) (stat tiles), [Timeline](../components/timeline.md), [Kanban](../components/kanban.md), [Calendar](../components/calendar.md), [Icon](../components/icon.md).
- **Feedback**: [Toast](../components/toast.md), [Alert](../components/alert.md), [Modal](../components/modal.md), [Notification](../components/notification.md), [Popover](../components/popover.md), [Loading](../components/loading.md) and [Empty](../components/empty.md).
- **Charts and editors**: [Chart](../components/chart.md) (Chart.js, ApexCharts, ECharts, Frappe Charts), [Tiptap](../components/tiptap.md), [Quill](../components/quill.md), [TinyMCE](../components/tinymce.md), [Editor.js](../components/editorjs.md) and [Code](../components/code.md).

Icons are names from [Iconify](https://icon-sets.iconify.design/) (`mdi:check`, `ph:house`), fetched once and stored in your app ([Icon](../components/icon.md)). Colors come from palettes of CSS variables, with an accent color you can change ([Colors & theming](../guides/colors.md)).

## Next steps

- [Installation](installation.md): Composer, the stylesheet, the script and a first form.
- [Recipes](recipes.md): whole screens built from several components.
- [Testing](../reference/testing.md) and [Troubleshooting](../reference/troubleshooting.md), once the app uses them.
