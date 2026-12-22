<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Str;

trait InteractsWithNaming
{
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

    public function eventName(string $name): string
    {
        return self::PREFIX.':'.$name;
    }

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

    public function shortHash(string $value, int $length = 8): string
    {
        return substr(md5($value), 0, $length);
    }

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
