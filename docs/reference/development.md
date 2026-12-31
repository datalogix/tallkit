# Development

Working on the package itself: installing it from a clone, running the tests, the linters and the workbench, and what the CI checks.

## Setting up

Clone the repository, then install the PHP and the Node dependencies and build the script:

```bash
git clone https://github.com/datalogix/tallkit.git
cd tallkit
composer setup   # composer install, npm install and npm run build
```

Node `^20.19.0`, `^22.13.0` or `>=24` is needed; the JavaScript tests (Vitest) need `^22.12.0`, `^24.0.0` or `>=26.0.0`.

`dist/` is committed and served to apps as it is: run `npm run build` after any change in `resources/js`, or keep `composer dev` running, which rebuilds it on every change.

## The workbench

There is no app in the repository: the components are tried in the [Orchestra Workbench](https://github.com/orchestral/workbench) of `workbench/`.

```bash
composer serve   # builds the workbench CSS, then serves it at http://127.0.0.1:8000
```

## Tests

```bash
composer test                                  # Pest, with a coverage report (needs PCOV or XDEBUG_MODE=coverage)
vendor/bin/pest --no-coverage                  # without a coverage driver
vendor/bin/pest --filter "test name"           # one test
vendor/bin/pest tests/Unit/HelpersTest.php     # one file
npm test                                       # the JavaScript (Vitest)
```

The PHP tests run on [Orchestra Testbench](https://github.com/orchestral/testbench). Each component's tests, its sub-parts included, are in `tests/Feature/View/Components/<Name>Test.php` (`ButtonTest.php`, `DatePickerTest.php`).

The values each component's `variant`, `size` and `color` know, for the warning logged in debug on an unknown one, are listed in `src/View/PropValues.php`: a new variant, or a new component with one of those props, goes there too (`tests/Unit/View/PropValuesTest.php` fails while a component with the prop is missing).

## Code style and static analysis

```bash
composer lint     # checks only: Pint, the views' format, PHPStan, Rector and npm run lint
composer format   # fixes PHP and Blade: Rector, Pint, then scripts/format-views.php
npm run lint      # ESLint, Prettier and Stylelint
npm run format    # fixes the JavaScript and the CSS
```

`scripts/format-views.php` puts each attribute of a tag with two or more on its own line, in the views and in the ` ```blade ` blocks of the docs. Pint alone would join them again: don't format by hand against it.

## Continuous integration

Every pull request and every push to `main` runs the tests on each supported PHP and Laravel, the linters, and the suite once more through [Blaze](https://github.com/livewire/blaze). Every PHP line has to be covered by a test:

```bash
XDEBUG_MODE=coverage vendor/bin/pest --parallel --coverage
```

## Documentation

Each component has its doc, `docs/components/<component>.md`, and the guides are in `docs/guides/`, `docs/README.md` being the site's menu. The [docs site](https://tallkit.datalogix.com.br/) renders them as they are, each ` ```blade ` block of a Usage section running live. `tests/Unit/DocsLinksTest.php` checks that every link between the docs reaches a page and a heading.
