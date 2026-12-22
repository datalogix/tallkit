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
        return collect([
            self::PREFIX,
            Str::slug((string) $prefix),
            $name === null ? Str::lower(Str::random(8)) : $this->idPart($name),
            Str::slug((string) $suffix),
        ])
            ->filter(fn ($value) => $value !== '')
            ->implode('-');
    }

    public function idPart(string|int $value): string
    {
        $value = (string) $value;
        $slug = Str::slug($value);

        return $slug !== '' && $slug === $value
            ? $slug
            : ltrim($slug.'-', '-').$this->shortHash($value);
    }

    public function shortHash(string $value, int $length = 8): string
    {
        return substr(md5($value), 0, $length);
    }

    public function stableId(string $prefix, ?string $name = null, ?string $suffix = null): string
    {
        $name = $name === null ? null : Str::slug(str_replace(['.', '[', ']'], '-', $name));
        $name = $name === '' ? null : $name;
        $scope = $this->inLivewire() ? $this->livewireComponent()?->getId() : null;
        $counts = $this->state('ids');
        $key = $prefix.'|'.$scope.'|'.$name.'|'.$suffix;

        do {
            $count = $counts[$key] = ($counts[$key] ?? 0) + 1;
            $id = $this->generateId(
                prefix: $scope ? "{$prefix}-{$scope}" : $prefix,
                name: $name ?? (string) $count,
                suffix: collect([$name !== null && $count > 1 ? $count : null, $suffix])->filter()->implode('-'),
            );
        } while (isset($counts['#'.$id]));

        $counts['#'.$id] = true;

        return $id;
    }
}
