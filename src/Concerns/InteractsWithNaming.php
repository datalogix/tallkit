<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Str;

trait InteractsWithNaming
{
    /**
     * The data attribute of a name, "data-tallkit-toast": every data-tallkit-* attribute a view writes comes from here,
     * never from a literal. The script's dataKey() writes the same.
     */
    public function dataKey(string $name): string
    {
        return 'data-'.self::PREFIX.'-'.$name;
    }

    /**
     * The name of a property the script keeps on window, "__tallkitToastQueue", as globalKey() in
     * resources/js/utils/naming.js, for an inline script that reaches it before the script loads.
     */
    public function globalKey(string $name): string
    {
        return '__'.self::PREFIX.$name;
    }

    /**
     * A browser event's name, "tallkit:modal-show", as the script's eventName() writes it: dispatch or listen to the
     * package's events through it.
     */
    public function eventName(string $name): string
    {
        return self::PREFIX.':'.$name;
    }

    /**
     * Internal: a CSS attribute selector for dataKey($name), "[data-tallkit-tab]", or with a value
     * "[data-tallkit-tab=\"a\"]" (quotes and backslashes escaped); a null or empty value matches the attribute alone.
     */
    public function dataSelector(string $name, string|int|null $value = null): string
    {
        return $value === null || $value === ''
            ? '['.$this->dataKey($name).']'
            : '['.$this->dataKey($name).'="'.addcslashes((string) $value, '"\\').'"]';
    }

    /**
     * "tallkit.part.part", the key of a value kept in the browser's storage, as storageKey() in
     * resources/js/utils/naming.js (which gives null when a part is missing).
     */
    public function storageKey(string ...$parts): string
    {
        return implode('.', [self::PREFIX, ...$parts]);
    }

    /**
     * Internal: an id "tallkit-prefix-name-suffix", parts slugged and blank ones left out; a random part when $name is
     * null, so it changes on every render: use stableId() for an id that must match across renders.
     */
    public function generateId(?string $prefix = null, ?string $name = null, ?string $suffix = null): string
    {
        $parts = [
            self::PREFIX,
            $this->slugPart((string) $prefix),
            $name === null ? Str::lower(Str::random(8)) : $this->idPart($name),
            $this->slugPart((string) $suffix),
        ];

        return implode('-', array_filter($parts, fn ($value) => $value !== ''));
    }

    /**
     * Internal: a value as an id part: as is when it is already a slug, else its slug plus a short hash, so values that
     * slug alike ("a.b", "a_b") still differ.
     */
    public function idPart(string|int $value): string
    {
        $value = (string) $value;
        $slug = $this->slugPart($value);

        return $slug !== '' && $slug === $value
            ? $slug
            : ltrim($slug.'-', '-').$this->shortHash($value);
    }

    // Str::slug(), skipped for a value that is already one: ids are built on most renders.
    protected function slugPart(string $value): string
    {
        return $value === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) ? $value : Str::slug($value);
    }

    /**
     * Internal: the first $length characters of the value's md5, for ids and keys, not for security.
     */
    public function shortHash(string $value, int $length = 8): string
    {
        return substr(md5($value), 0, $length);
    }

    /**
     * Internal: an id unique in the request that comes out the same on every render of the same view, so Livewire's
     * morph keeps the element: counted by prefix and name, with the Livewire component's id when inside one
     * ("tallkit-field-<component>-email"). A second id with the same name gets a count suffix.
     */
    public function stableId(string $prefix, ?string $name = null, ?string $suffix = null): string
    {
        $name = $name === null ? null : $this->slugPart(str_replace(['.', '[', ']'], '-', $name));
        $name = $name === '' ? null : $name;
        $scope = $this->inLivewire() ? $this->livewireComponent()?->getId() : null;
        $counts = $this->state('ids');
        $key = $prefix.'|'.$scope.'|'.$name.'|'.$suffix;

        do {
            $count = $counts[$key] = ($counts[$key] ?? 0) + 1;
            $id = $this->generateId(
                prefix: $scope ? "{$prefix}-{$scope}" : $prefix,
                name: $name ?? (string) $count,
                suffix: implode('-', array_filter([$name !== null && $count > 1 ? $count : null, $suffix])),
            );
        } while (isset($counts['#'.$id]));

        $counts['#'.$id] = true;

        return $id;
    }
}
