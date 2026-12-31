# Documentation

The guides, in the order the site's menu shows them. Each component has its own doc, `components/<component>.md`, listed on the site by category.

## Getting started

- [Introduction](getting-started/introduction.md): what the package solves, its requirements, the tag syntax and the components
- [Installation](getting-started/installation.md): Composer, the stylesheet, the script, dark mode and a first form
- [Scripts & assets](getting-started/scripts.md): how the package script reaches the page, Alpine.js, the ESM plugin and the Content Security Policy
- [Configuration](getting-started/configuration.md): the config file, the translations and replacing a component's view
- [Recipes](getting-started/recipes.md): whole screens built from several components (a form, a dashboard, a modal, tabs, a filtered table, an admin create and edit panel, a confirmed bulk action, toasts)

## Guides

- [Colors & theming](guides/colors.md): the color palettes and the variant vocabulary (solid, soft, subtle, outline, ghost), a palette of your own, the color scheme per panel (inverse surfaces, `scheme="dark"`) and media-based dark mode, the accent and focus colors, touch targets and the CSS layers
- [Shared props](guides/shared-props.md): the groups of props several components accept
- [JavaScript](guides/javascript.md): the `tallkit` object, magics, directives and events
- [PHP helpers](guides/php.md): the global helpers, the `TALLKit` facade and the Artisan commands
- [HTML document](guides/html.md): the whole page shell, from `<!DOCTYPE html>` to `</html>`

## Reference

- [Testing](reference/testing.md): testing views and Livewire components that use the components, and the JavaScript side
- [Troubleshooting](reference/troubleshooting.md): common problems by symptom, from missing styles to icons and uploads
- [Development](reference/development.md): working on the package itself: the workbench, the PHP and JavaScript tests, the linters and what the CI checks
