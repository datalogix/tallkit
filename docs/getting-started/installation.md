# Installation

The Composer package, the stylesheet in your Tailwind build, the script, dark mode, the files you can change, and a first form to check that it all works.

## Package

Install the package with Composer:

```bash
composer require datalogix/tallkit
```

The service provider and the `TALLKit` facade are registered automatically by Laravel package discovery. The package needs PHP 8.2 and Laravel 12.14 or 13 (see the [requirements](introduction.md#requirements)).

For `wire:model` on the fields, uploads, toasts and modals sent from a component, and the other Livewire features, install Livewire 4.4.14 or later too:

```bash
composer require livewire/livewire
```

## Styles

The components are styled with Tailwind CSS 4 utilities, so your Tailwind build has to include the package's stylesheet. Import it in your CSS entry, `resources/css/app.css`, after `tailwindcss` (the path is relative to that file):

```css
@import "tailwindcss";
@import "../../vendor/datalogix/tallkit/resources/css/tallkit.css";
```

The stylesheet does three things:

- It adds the package to your build's sources. Tailwind 4 finds your own views by itself but skips `vendor/`, so `tallkit.css` declares the package's views and PHP classes with `@source '../views'` and `@source '../../src'`; there is no `@source` line to add for TALLKit.
- It defines the color palettes, the accent color, the sizes and the animations the components use, as CSS variables and `@theme` values ([Colors & theming](../guides/colors.md)).
- It makes the `dark` variant follow the `dark` class on `<html>`, and the scheme of the [panels](../guides/colors.md#color-schemes) that force or invert it (an inverse card, an inverse header...). Declare your own `@custom-variant dark` after the import to change it; [Media-based dark mode](../guides/colors.md#media-based-dark-mode) has one that follows the system and keeps the panels working.

The package's own CSS sits in Tailwind's `base` and `components` layers, so a utility you put on a component wins over it. See [Colors & theming](../guides/colors.md#how-the-package-css-layers-with-yours) for the few rules that need `!`.

Classes you pass to the components (`class="..."`, `icon:class="..."`, the `defaults` of the config file) are found where you write them: in your views, and in `config/` or `app/` for the ones written in PHP. They must be written whole, as Tailwind reads them in the source: see [Troubleshooting](../reference/troubleshooting.md#a-class-has-no-effect).

Build the CSS as usual, with `npm run dev` or `npm run build`.

## Script

Nothing to add: the package's script tag is injected before `</body>` on every page that renders a component or a Livewire component. It uses the Alpine.js already on the page, such as the one Livewire ships, and loads Alpine 3 with the plugins it needs when there is none.

To place the tag yourself, set `inject_assets` to `false` in the config and add `@tallkitScripts` to your layout, before `@livewireScripts` or your own Alpine script. An app that bundles Alpine in its own JavaScript registers the package as an Alpine plugin instead. [Scripts & assets](scripts.md) covers both, the pages where the tag is not injected, caching and the Content Security Policy.

## Layout and dark mode

[`tk:html`](../guides/html.md) is the whole page shell: `<html>` with the app's language and text direction, the meta tags, the CSRF token, your Vite entries (`resources/css/app.css` and `resources/js/app.js` when they exist), the script that applies light or dark mode before the first paint, the toast area and the confirmation dialog. A layout made of it, `resources/views/components/layouts/app.blade.php`:

```blade static
@props(['title' => config('app.name')])

<tk:html :$title>
    <tk:main container>
        {{ $slot }}
    </tk:main>
</tk:html>
```

Pages then use it as `<x-layouts.app title="Contact">...</x-layouts.app>`.

With a layout of your own instead of `tk:html`, add three tags to it:

```blade static
<head>
    <tk:appearance />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{ $slot }}

    <tk:toast />
    <tk:confirm />
</body>
```

- [`tk:appearance`](../components/appearance.md#without-tkhtml) goes in the `<head>`, before the stylesheets. It adds the `dark` class to `<html>` before the page paints, following the user's choice or the system setting, so a dark page never flashes light.
- [`tk:toast`](../components/toast.md) is the area where toasts appear; without it, `toast()` shows nothing.
- [`tk:confirm`](../components/modal.md#asking-from-a-button-or-from-javascript) is the dialog that `confirm="..."` on buttons and links asks through.

Users switch the mode with [`tk:appearance.toggle`](../components/appearance.md), or the selector in the account menu of [`tk:layout.sidebar`](../components/layout.md).

## Files you can change

The package works without publishing anything.

| What | How | See |
|------|-----|-----|
| The config file | `php artisan vendor:publish --tag=tallkit-config` writes `config/tallkit.php` | [Configuration](configuration.md#config-file) |
| A component's view | Copy it from `vendor/datalogix/tallkit/resources/views/` to `resources/views/tallkit/`, at the same path | [Configuration](configuration.md#customizing-the-views) |
| The texts | Add the English text as a key to your app's `lang/{locale}.json`: it wins over the package's | [Configuration](configuration.md#translations) |

The config file is the only thing with a publish tag. The views and translations have none: your `resources/views/tallkit/` folder is read before the package's views, and your `lang/` files before its `lang/pt_BR.json`.

Two Artisan commands help in production ([PHP helpers](../guides/php.md#commands)):

- `php artisan tallkit:icons` fetches the icons your views use ahead of time, so they show on the first page load. `php artisan optimize` runs it too.
- `php artisan tallkit:prune-uploads` deletes the images and videos the editors uploaded that nothing uses anymore. The editors' uploads go to the `public` disk: run `php artisan storage:link` if you use [Tiptap](../components/tiptap.md), [Quill](../components/quill.md) or [TinyMCE](../components/tinymce.md) with uploads.

## A first form

To see the whole chain at work (styles, script, Livewire binding, validation and toasts), make a Livewire component:

```bash
php artisan make:livewire ContactForm --class
```

The class, `app/Livewire/ContactForm.php`:

```php
namespace App\Livewire;

use Livewire\Component;

class ContactForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $message = '';

    public function send(): void
    {
        $this->validate([
            'name' => 'required',
            'email' => 'required|email',
            'message' => 'required|min:10',
        ]);

        // Send the message...

        $this->reset();

        $this->toast()->success('Thanks, we will be in touch.');
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
```

Its view, `resources/views/livewire/contact-form.blade.php`:

```blade
<tk:form.card
    wire:submit="send"
    title="Contact us"
    submit:label="Send message"
>
    <tk:input
        wire:model="name"
        label="Name"
    />
    <tk:input
        wire:model="email"
        type="email"
        label="Email"
    />
    <tk:textarea
        wire:model="message"
        label="Message"
    />
</tk:form.card>
```

```php live
public string $name = '';

public string $email = '';

public string $message = '';

public function send(): void
{
    $this->validate([
        'name' => 'required',
        'email' => 'required|email',
        'message' => 'required|min:10',
    ]);

    $this->reset();

    $this->toast()->success('Thanks, we will be in touch.');
}
```

And a page that renders it, through the layout above, with a route to it:

```blade static
<x-layouts.app title="Contact">
    <livewire:contact-form />
</x-layouts.app>
```

```php
Route::view('/contact', 'contact');
```

## Checking it works

Open `/contact` and check, in order:

1. **The card is styled**: a white box with a border, the title in its header and a full-width "Send message" button. Unstyled fields and a plain button mean the stylesheet is not in your build: see [Troubleshooting](../reference/troubleshooting.md#components-have-no-styles).
2. **The script is on the page**: the page source ends with `<script src="/tallkit/tallkit.js?id=..." data-navigate-once ...>` before `</body>`, and the browser console has no `[tallkit]` warning. In the console, `window.tallkit` is an object.
3. **Validation**: sending the empty form shows "The name field is required." and the other messages under their fields, outlines them in red, moves the focus to Name and shows an error toast at the corner.
4. **Binding and toasts**: filling the three fields and sending empties them and shows "Thanks, we will be in touch." in a green toast.
5. **Dark mode**: add `<tk:appearance.toggle />` anywhere on the page and click it: the card and the fields turn dark, and the choice is kept after a reload, without a light flash.

Next: [Recipes](recipes.md), for whole screens built from the components.
