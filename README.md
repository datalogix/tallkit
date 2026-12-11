# TALLKit

[![Latest Stable Version](https://poser.pugx.org/datalogix/tallkit/version)](https://packagist.org/packages/datalogix/tallkit)
[![Total Downloads](https://poser.pugx.org/datalogix/tallkit/downloads)](https://packagist.org/packages/datalogix/tallkit)
[![datalogix](https://github.com/datalogix/tallkit/actions/workflows/datalogix.yml/badge.svg)](https://github.com/datalogix/tallkit/actions/workflows/datalogix.yml)
[![codecov](https://codecov.io/gh/datalogix/tallkit/branch/main/graph/badge.svg)](https://codecov.io/gh/datalogix/tallkit)
[![License](https://poser.pugx.org/datalogix/tallkit/license)](https://packagist.org/packages/datalogix/tallkit)

About a hundred Blade components for Laravel apps on the TALL stack (Tailwind, Alpine.js, Laravel, Livewire), usable with or without Livewire: forms, layouts, navigation, data display, charts and editors.

```bash
composer require datalogix/tallkit
```

One tag gets the label, the validation error, the old input and dark mode:

```blade
<tk:input
    name="email"
    type="email"
    icon="mdi:email-outline"
/>

<tk:button
    type="submit"
    variant="primary"
>
    Sign in
</tk:button>
```

Requires PHP 8.2+, Laravel 12.14+ or 13 and Tailwind CSS 4; Livewire 4.4.8+ is optional.

## Documentation

Installation, guides and every component with live examples: **[tallkit.datalogix.com.br](https://tallkit.datalogix.com.br/)**

## License

The MIT License (MIT). See [LICENSE](LICENSE). The bundled icons keep [their own licenses](resources/icons/LICENSES.md).
