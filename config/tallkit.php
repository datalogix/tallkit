<?php

return [
    // 'auto': pages that render a component (or a Livewire one); true: every HTML page;
    // false: never (use @tallkitScripts). A page that already has @tallkitScripts is left alone.
    'inject_assets' => 'auto',

    // Without Alpine on the page, loads it and its plugins from unpkg.com, a third party (add it to your CSP).
    // false: you load Alpine and the plugins it needs (collapse, focus, persist, resize, mask, sort) yourself.
    'load_alpine' => true,

    // Keeps the merged classes of the components in view.compiled (tallkit-classes.php).
    'cache_classes' => true,

    // With livewire/blaze installed, compiles the package's components with it (faster rendering); false: plain Blade.
    'blaze' => true,

    // The appearance a browser with no stored choice opens in: 'system' (follows the operating system), 'light' or 'dark'.
    // It is not stored: the user's own choice, System included, wins.
    'appearance' => 'system',

    // true: on touch screens (pointer: coarse), buttons, menu items and field triggers are at least 44px high
    // (icon-only buttons also 44px wide). Set --tallkit-touch-target in your CSS for another size;
    // touch="false" on a component opts it out (touch="true" opts it in while this is false).
    'touch_target' => false,

    // Your own colors: each needs a .tallkit-color-{name} class setting the shades and the solid and fill variables.
    'colors' => [],

    // Attributes every use of a component gets, as if written on its tag; the tag's own win.
    // Keyed by tag without "tk:": ['section' => ['icon:class' => 'text-blue-400'], 'table' => ['dense' => true]].
    'defaults' => [],

    'avatar' => [
        // true sends the email/username to unavatar.io, a third party. false: only URLs show as images.
        'unavatar' => false,
    ],

    'address' => [
        // true sends the zipcode from the browser to viacep.com.br and brasilapi.com.br, third parties.
        // A URL of your own with {zipcode} answers JSON with address, neighborhood, city and state (404: not found).
        // false: no lookup. An array sets the lookup options (url, timeout...).
        'lookup' => true,
    ],

    // By app locale (or its language), or one plain map for all: mask => input names, the most specific first.
    // A locale without one gets none.
    'masks' => [
        'pt_BR' => [
            '99999-999' => ['cep', 'zipcode', 'zip-code'],
            '99/99/9999 99:99' => ['datetime', 'date_time', '_at'],
            '99/99/9999' => ['date', 'birthdate', 'birth_date', '_on'],
            '99:99' => ['time'],
            '999.999.999-99' => ['cpf'],
            '**.***.***/****-99' => ['cnpj'],
            '(99) 999999999' => ['tel', 'phone', 'telephone', 'cellphone', 'mobile', 'whatsapp'],
        ],
    ],

    // The schemes a link (href) may have besides a relative URL; any other is dropped. javascript:, vbscript: and data:
    // are dropped even when listed: they run a script.
    'url' => [
        'allowed_schemes' => ['http', 'https', 'mailto', 'tel', 'sms', 'whatsapp'],
    ],

    // Separators of the numbers the components write (TALLKit::formatNumber()), whatever the locale. Null: the app
    // locale's own (1.234,5 in pt_BR, 1,234.5 in en), or "." and "," without the intl extension.
    'number' => [
        'decimal_separator' => null,
        'thousands_separator' => null,
    ],

    'tooltip' => [
        // Milliseconds.
        'delay' => 200,
        // top, bottom, left or right; start, center or end.
        'position' => 'top',
        'align' => 'center',
        'arrow' => true,
        // null, 'accent' or 'inverse'.
        'variant' => null,
        // null (md), 'xs', 'sm', 'lg' or 'xl'.
        'size' => null,
    ],

    'icon' => [
        // Icons missing from the bundle and from storage/app/tallkit/icons are fetched from api.iconify.design
        // after the response (they show on the next load). false: only `php artisan tallkit:icons` fetches them.
        'fetch' => true,
        // Seconds an icon found nowhere waits before it is looked up again.
        'missing_ttl' => 60 * 60 * 24,
        // Iconify collections tried in order for a name without one ("home" → "mdi:home", ...).
        'collections' => [
            'mdi',
            'material-symbols',
            'material-symbols-light',
            'ic',
            'ph',
            'solar',
            'tabler',
            'hugeicons',
            'fluent',
            'heroicons',
            'arcticons',
            'openmoji',
            'game-icons',
        ],
    ],

    'upload' => [
        // The editors' uploads (tiptap, quill, tinymce). false: they keep files inline.
        'enabled' => true,
        'route' => '/tallkit/upload',
        // throttle:tallkit.uploads: 60 per minute per user (or IP); without it uploads have no limit.
        'middleware' => ['web', 'throttle:tallkit.uploads'],
        // null: the default guard. A link works only for the user it was made for.
        'guard' => null,
        // Minutes the upload link in a page lasts (an older page must be reloaded).
        'url_ttl' => 60 * 24,
        // Minutes: a guest link is in a page anyone can open.
        'guest_url_ttl' => 60 * 2,
        // What a guest link takes (anyone may use it to store files). Size in KB.
        // null (in either key): no guest limit besides the ones below.
        'guest_types' => ['image'],
        'guest_max_size' => 2048,
        // Needs a public URL: run php artisan storage:link for "public".
        'disk' => 'public',
        // null: only the disk above.
        'allowed_disks' => null,
        // Inside the disk. tallkit:prune-uploads only deletes in here, and refuses an empty one.
        'directory' => 'tallkit-uploads',
        // []: every known kind but code (json, js, html...).
        // Never add svg, html or js: served from your domain, they run scripts (stored XSS).
        'allowed_extensions' => [
            'jpg', 'jpeg', 'png', 'gif', 'webp',
            'mp4', 'mov', 'webm',
            'mp3', 'wav',
            'pdf',
            'doc', 'docx',
            'xls', 'xlsx',
            'ppt', 'pptx',
            'zip', 'rar', '7z',
            'txt', 'md', 'csv',
        ],
        // More extensions for a kind (['image' => ['heic']]) or kinds of your own (['model' => ['stl']]).
        // Taken only when listed above (or when above is []): the same warning about svg, html and js applies.
        'file_types' => [],
        // KB, by kind (the rest take "default", else 20480), or one number for all.
        'max_size' => [
            'image' => 5120,
            'video' => 51200,
            'default' => 20480,
        ],
        // true: Livewire's upload limit becomes the largest size above, at least its own 12 MB
        // (unless the app sets its own rules).
        'livewire_max_size' => true,
    ],
];
