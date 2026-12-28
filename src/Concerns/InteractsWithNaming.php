<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Str;

trait InteractsWithNaming
{
    public function dataKey(string $name): string
    {
        return 'data-'.self::PREFIX.'-'.$name;
    }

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

    public function storageKey(string ...$parts): ?string
    {
        return in_array('', $parts, true) ? null : implode('.', [self::PREFIX, ...$parts]);
    }

    public function elementId(?string $prefix, string|int $name, ?string $suffix = null): string
    {
        return $this->joinId($prefix, $this->idPart($name), $suffix);
    }

    public function randomId(?string $prefix = null, ?string $suffix = null): string
    {
        return $this->joinId($prefix, Str::lower(Str::random(8)), $suffix);
    }

    private function joinId(?string $prefix, string $name, ?string $suffix = null): string
    {
        $parts = [self::PREFIX, $this->slugPart((string) $prefix), $name, $this->slugPart((string) $suffix)];

        return implode('-', array_filter($parts, fn ($value) => $value !== ''));
    }

    public function idPart(string|int $value): string
    {
        $value = (string) $value;
        $normal = $this->idSeparators($value);
        $slug = $this->slugPart($normal);

        return $slug !== '' && $slug === $normal
            ? $slug
            : ltrim($slug.'-', '-').$this->shortHash($value);
    }

    private function idSeparators(string $value): string
    {
        return strpbrk($value, '.[]') === false ? $value : trim(preg_replace('/[.\[\]]+/', '-', $value), '-');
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
        $name = $name === null ? null : $this->slugPart($this->idSeparators($name));
        $name = $name === '' ? null : $name;
        $scope = $this->isRenderingLivewire() ? $this->livewireComponent()?->getId() : null;
        $counts = $this->state('ids');
        $key = $prefix.'|'.$scope.'|'.$name.'|'.$suffix;

        do {
            $count = $counts[$key] = ($counts[$key] ?? 0) + 1;
            $id = $this->elementId(
                prefix: $scope ? "{$prefix}-{$scope}" : $prefix,
                name: $name ?? (string) $count,
                suffix: implode('-', array_filter([$name !== null && $count > 1 ? $count : null, $suffix])),
            );
        } while (isset($counts['#'.$id]));

        $counts['#'.$id] = true;

        return $id;
    }
}
