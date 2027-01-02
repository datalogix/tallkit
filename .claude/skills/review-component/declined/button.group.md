# button.group

- 2026-10-13 — removing the `group/button` class from `button/group.blade.php` because no package view, CSS or JS uses a `group-*/button` variant — removed on approval, then restored the same day after the user questioned it; Claude's reading: it is a public hook for app classes (`group-hover/button:`), like `group/row`, `group/chip` and `group/item`, which the package also declares without using
