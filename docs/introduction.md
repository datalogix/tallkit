# Introduction

About a hundred Blade components for Laravel apps on the TALL stack (Tailwind, Alpine.js, Laravel, Livewire): layout, navigation, forms, data display, charts and editors, usable with or without Livewire.

## Requirements

- PHP 8.2 or later
- Laravel 12.14 or later, or Laravel 13
- Tailwind CSS 4
- Alpine.js 3 with the collapse, focus, persist, resize, mask and sort plugins. Livewire's Alpine has them; without Alpine on the page, the package loads them itself.
- Livewire 4.2 or later, optional: needed for `wire:model` on the fields, uploads, toasts and modals opened from components, notifications and `DateRange` properties

## Usage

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

`<tallkit:*>`, `<x-tallkit::*>` (Laravel's own syntax) and `<x-tk::*>` work too, and can be mixed in one view.
