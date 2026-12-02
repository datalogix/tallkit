# TALLKit

About a hundred Blade components for Laravel apps on the TALL stack (Tailwind, Alpine.js, Laravel, Livewire): layout, navigation, forms, data display, charts and editors, usable with or without Livewire.

## Requirements

- PHP 8.2 or later
- Laravel 12.14 or later, or Laravel 13
- Tailwind CSS 4
- Alpine.js 3 with the collapse, focus, persist, resize, mask and sort plugins. Livewire's Alpine has them; without Alpine on the page, the package loads them itself.
- Livewire 4.2 or later, optional: needed for `wire:model` on the fields, uploads, toasts and modals opened from components, notifications and `DateRange` properties

## Installation

```bash
composer require datalogix/tallkit
```

The service provider is registered automatically by Laravel package discovery.

### Styles

Import the package stylesheet in your Tailwind entry file, after `tailwindcss`:

```css
@import "tailwindcss";
@import "../../vendor/datalogix/tallkit/resources/css/tallkit.css";
```

The stylesheet registers the package views as a Tailwind source, so the classes the components use end up in your build. It also makes the `dark` variant follow the `dark` class on `<html>`, which the appearance toggle sets; declare your own `@custom-variant dark` after the import to change it.

The package's own CSS sits in Tailwind's `base` and `components` layers, so a utility you put on a component wins over it. See [Colors](https://github.com/datalogix/tallkit/blob/main/docs/colors.md) for the palettes, the accent color and the few rules that need `!`.

### Scripts

Nothing to add: the script tag is injected before `</body>` on every page that renders a component or a Livewire component, and it uses the Alpine.js already on the page (loading it when there is none). To place the tag yourself, set `inject_assets` to `false` and add `@tallkitScripts` to your layout, before `@livewireScripts`.

See [Scripts](https://github.com/datalogix/tallkit/blob/main/docs/scripts.md) for when the tag is not injected, apps that bundle Alpine (ESM plugin), caching and the Content Security Policy.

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

## Guides

- [Scripts](https://github.com/datalogix/tallkit/blob/main/docs/scripts.md): the script injection, `@tallkitScripts`, Alpine.js, the ESM plugin and the Content Security Policy.
- [Configuration](https://github.com/datalogix/tallkit/blob/main/docs/configuration.md): the config keys, translations and customizing the views.
- [PHP](https://github.com/datalogix/tallkit/blob/main/docs/php.md): the `toast()`, `alert()` and `route_detect()` helpers, the `TALLKit` facade and the Artisan commands.
- [Shared props](https://github.com/datalogix/tallkit/blob/main/docs/shared-props.md): the element, field and field control props several components accept.
- [JavaScript](https://github.com/datalogix/tallkit/blob/main/docs/javascript.md): the `tallkit` object, the `$tallkit` magic, the `x-tooltip` directive and the document events.
- [Colors](https://github.com/datalogix/tallkit/blob/main/docs/colors.md): the color palettes, your own palettes, the accent color, the disabled opacity and how the package CSS layers with yours.

## Components

Each component is documented in its own file under [`docs/`](https://github.com/datalogix/tallkit/tree/main/docs).

- [Accordion](https://github.com/datalogix/tallkit/blob/main/docs/accordion.md)
- [Address](https://github.com/datalogix/tallkit/blob/main/docs/address.md)
- [Alert](https://github.com/datalogix/tallkit/blob/main/docs/alert.md)
- [ApexCharts](https://github.com/datalogix/tallkit/blob/main/docs/apexcharts.md)
- [Appearance](https://github.com/datalogix/tallkit/blob/main/docs/appearance.md)
- [Aside](https://github.com/datalogix/tallkit/blob/main/docs/aside.md)
- [Autocomplete](https://github.com/datalogix/tallkit/blob/main/docs/autocomplete.md)
- [Avatar](https://github.com/datalogix/tallkit/blob/main/docs/avatar.md)
- [Badge](https://github.com/datalogix/tallkit/blob/main/docs/badge.md)
- [Brand](https://github.com/datalogix/tallkit/blob/main/docs/brand.md)
- [Breadcrumb](https://github.com/datalogix/tallkit/blob/main/docs/breadcrumb.md)
- [Button](https://github.com/datalogix/tallkit/blob/main/docs/button.md)
- [Calendar](https://github.com/datalogix/tallkit/blob/main/docs/calendar.md)
- [Card](https://github.com/datalogix/tallkit/blob/main/docs/card.md)
- [Carousel](https://github.com/datalogix/tallkit/blob/main/docs/carousel.md)
- [Chart](https://github.com/datalogix/tallkit/blob/main/docs/chart.md)
- [Chart.js](https://github.com/datalogix/tallkit/blob/main/docs/chartjs.md)
- [Checkbox](https://github.com/datalogix/tallkit/blob/main/docs/checkbox.md)
- [Clearable](https://github.com/datalogix/tallkit/blob/main/docs/clearable.md)
- [Code](https://github.com/datalogix/tallkit/blob/main/docs/code.md)
- [Color picker](https://github.com/datalogix/tallkit/blob/main/docs/color-picker.md)
- [Combobox](https://github.com/datalogix/tallkit/blob/main/docs/combobox.md)
- [Command](https://github.com/datalogix/tallkit/blob/main/docs/command.md)
- [Composer](https://github.com/datalogix/tallkit/blob/main/docs/composer.md)
- [Container](https://github.com/datalogix/tallkit/blob/main/docs/container.md)
- [Content](https://github.com/datalogix/tallkit/blob/main/docs/content.md)
- [Context](https://github.com/datalogix/tallkit/blob/main/docs/context.md)
- [Copyable](https://github.com/datalogix/tallkit/blob/main/docs/copyable.md)
- [Credit card](https://github.com/datalogix/tallkit/blob/main/docs/credit-card.md)
- [Danger zone](https://github.com/datalogix/tallkit/blob/main/docs/danger-zone.md)
- [Data list](https://github.com/datalogix/tallkit/blob/main/docs/data-list.md)
- [Date picker](https://github.com/datalogix/tallkit/blob/main/docs/date-picker.md)
- [Datetime picker](https://github.com/datalogix/tallkit/blob/main/docs/datetime-picker.md)
- [Display](https://github.com/datalogix/tallkit/blob/main/docs/display.md)
- [Dropdown](https://github.com/datalogix/tallkit/blob/main/docs/dropdown.md)
- [ECharts](https://github.com/datalogix/tallkit/blob/main/docs/echarts.md)
- [Editor.js](https://github.com/datalogix/tallkit/blob/main/docs/editorjs.md)
- [Element](https://github.com/datalogix/tallkit/blob/main/docs/element.md)
- [Empty](https://github.com/datalogix/tallkit/blob/main/docs/empty.md)
- [Error](https://github.com/datalogix/tallkit/blob/main/docs/error.md)
- [Fetchable](https://github.com/datalogix/tallkit/blob/main/docs/fetchable.md)
- [Field](https://github.com/datalogix/tallkit/blob/main/docs/field.md)
- [Fieldset](https://github.com/datalogix/tallkit/blob/main/docs/fieldset.md)
- [Flag](https://github.com/datalogix/tallkit/blob/main/docs/flag.md)
- [Footer](https://github.com/datalogix/tallkit/blob/main/docs/footer.md)
- [Form](https://github.com/datalogix/tallkit/blob/main/docs/form.md)
- [Frappe Charts](https://github.com/datalogix/tallkit/blob/main/docs/frappe-charts.md)
- [Full Calendar](https://github.com/datalogix/tallkit/blob/main/docs/full-calendar.md)
- [Google](https://github.com/datalogix/tallkit/blob/main/docs/google.md)
- [Header](https://github.com/datalogix/tallkit/blob/main/docs/header.md)
- [Heading](https://github.com/datalogix/tallkit/blob/main/docs/heading.md)
- [Highlight.js](https://github.com/datalogix/tallkit/blob/main/docs/highlightjs.md)
- [Html](https://github.com/datalogix/tallkit/blob/main/docs/html.md)
- [Icon](https://github.com/datalogix/tallkit/blob/main/docs/icon.md)
- [Input](https://github.com/datalogix/tallkit/blob/main/docs/input.md)
- [Item](https://github.com/datalogix/tallkit/blob/main/docs/item.md)
- [Kanban](https://github.com/datalogix/tallkit/blob/main/docs/kanban.md)
- [Kbd](https://github.com/datalogix/tallkit/blob/main/docs/kbd.md)
- [Label](https://github.com/datalogix/tallkit/blob/main/docs/label.md)
- [Layout](https://github.com/datalogix/tallkit/blob/main/docs/layout.md)
- [Legend](https://github.com/datalogix/tallkit/blob/main/docs/legend.md)
- [Link](https://github.com/datalogix/tallkit/blob/main/docs/link.md)
- [List](https://github.com/datalogix/tallkit/blob/main/docs/list.md)
- [Listbox](https://github.com/datalogix/tallkit/blob/main/docs/listbox.md)
- [Loadable](https://github.com/datalogix/tallkit/blob/main/docs/loadable.md)
- [Loading](https://github.com/datalogix/tallkit/blob/main/docs/loading.md)
- [Main](https://github.com/datalogix/tallkit/blob/main/docs/main.md)
- [Menu](https://github.com/datalogix/tallkit/blob/main/docs/menu.md)
- [Modal](https://github.com/datalogix/tallkit/blob/main/docs/modal.md)
- [Money](https://github.com/datalogix/tallkit/blob/main/docs/money.md)
- [Nav](https://github.com/datalogix/tallkit/blob/main/docs/nav.md)
- [Notification](https://github.com/datalogix/tallkit/blob/main/docs/notification.md)
- [OTP](https://github.com/datalogix/tallkit/blob/main/docs/otp.md)
- [Page](https://github.com/datalogix/tallkit/blob/main/docs/page.md)
- [Pagination](https://github.com/datalogix/tallkit/blob/main/docs/pagination.md)
- [Password](https://github.com/datalogix/tallkit/blob/main/docs/password.md)
- [Phone](https://github.com/datalogix/tallkit/blob/main/docs/phone.md)
- [Popover](https://github.com/datalogix/tallkit/blob/main/docs/popover.md)
- [Pretty Print JSON](https://github.com/datalogix/tallkit/blob/main/docs/pretty-print-json.md)
- [Preview](https://github.com/datalogix/tallkit/blob/main/docs/preview.md)
- [Progress](https://github.com/datalogix/tallkit/blob/main/docs/progress.md)
- [Quill](https://github.com/datalogix/tallkit/blob/main/docs/quill.md)
- [Radio](https://github.com/datalogix/tallkit/blob/main/docs/radio.md)
- [Range](https://github.com/datalogix/tallkit/blob/main/docs/range.md)
- [Rating](https://github.com/datalogix/tallkit/blob/main/docs/rating.md)
- [Section](https://github.com/datalogix/tallkit/blob/main/docs/section.md)
- [Select](https://github.com/datalogix/tallkit/blob/main/docs/select.md)
- [Separator](https://github.com/datalogix/tallkit/blob/main/docs/separator.md)
- [Sidebar](https://github.com/datalogix/tallkit/blob/main/docs/sidebar.md)
- [Similar](https://github.com/datalogix/tallkit/blob/main/docs/similar.md)
- [Skeleton](https://github.com/datalogix/tallkit/blob/main/docs/skeleton.md)
- [Slider](https://github.com/datalogix/tallkit/blob/main/docs/slider.md)
- [Spacer](https://github.com/datalogix/tallkit/blob/main/docs/spacer.md)
- [Status](https://github.com/datalogix/tallkit/blob/main/docs/status.md)
- [Stepper](https://github.com/datalogix/tallkit/blob/main/docs/stepper.md)
- [Submit](https://github.com/datalogix/tallkit/blob/main/docs/submit.md)
- [Switch](https://github.com/datalogix/tallkit/blob/main/docs/switch.md)
- [Tab](https://github.com/datalogix/tallkit/blob/main/docs/tab.md)
- [Table](https://github.com/datalogix/tallkit/blob/main/docs/table.md)
- [Table of contents](https://github.com/datalogix/tallkit/blob/main/docs/toc.md)
- [Terms](https://github.com/datalogix/tallkit/blob/main/docs/terms.md)
- [Text](https://github.com/datalogix/tallkit/blob/main/docs/text.md)
- [Textarea](https://github.com/datalogix/tallkit/blob/main/docs/textarea.md)
- [Time](https://github.com/datalogix/tallkit/blob/main/docs/time.md)
- [Time picker](https://github.com/datalogix/tallkit/blob/main/docs/time-picker.md)
- [Timeline](https://github.com/datalogix/tallkit/blob/main/docs/timeline.md)
- [TinyMCE](https://github.com/datalogix/tallkit/blob/main/docs/tinymce.md)
- [Tiptap](https://github.com/datalogix/tallkit/blob/main/docs/tiptap.md)
- [Toast](https://github.com/datalogix/tallkit/blob/main/docs/toast.md)
- [Toggle](https://github.com/datalogix/tallkit/blob/main/docs/toggle.md)
- [Transition](https://github.com/datalogix/tallkit/blob/main/docs/transition.md)
- [Upload](https://github.com/datalogix/tallkit/blob/main/docs/upload.md)

## Testing

```bash
composer setup   # installs the PHP and JavaScript dependencies and builds dist/
composer lint    # Pint, PHPStan, Rector, ESLint, Prettier and Stylelint
composer test    # the Pest suite
npm test         # the Vitest suite (npm test -- --coverage for the coverage of resources/js/utils and mixins)
```

`composer test` writes a coverage report, so it needs PCOV or Xdebug in coverage mode; without one, run `composer test -- --no-coverage`.

The JavaScript side needs Node `^20.19`, `^22.13` or 24 and later, and npm; the Vitest suite needs Node `^22.12`, 24, or 26 and later, and `composer lint` (Stylelint) `^22.22.2`, `^24.15` or 26 and later.

Release notes are in the [GitHub releases](https://github.com/datalogix/tallkit/releases).

## License

TALLKit is open-source software licensed under the [MIT license](https://github.com/datalogix/tallkit/blob/main/LICENSE).

The icons bundled in `resources/icons` keep their own licenses, listed in [resources/icons/LICENSES.md](https://github.com/datalogix/tallkit/blob/main/resources/icons/LICENSES.md).
