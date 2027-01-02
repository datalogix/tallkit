<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Str;

trait InteractsWithNaming
{
    // The keys of the package tags rendering at this point (ComponentTagCompiler), reset for each Livewire component.
    public static array $tagPath = [];

    private const SLUG_ASCII = ['a' => 'àáâãäåÀÁÂÃÄÅ', 'c' => 'çÇ', 'e' => 'èéêëÈÉÊË', 'i' => 'ìíîïÌÍÎÏ', 'n' => 'ñÑ', 'o' => 'òóôõöÒÓÔÕÖ', 'u' => 'ùúûüÙÚÛÜ', 'y' => 'ýÿÝ'];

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

    // The same as slug() in resources/js/utils/naming.js, skipped for a value that is already one: ids are built on most renders.
    protected function slugPart(string $value): string
    {
        if ($value === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            return $value;
        }

        static $ascii;
        $ascii ??= collect(self::SLUG_ASCII)
            ->flatMap(fn (string $chars, string $letter) => array_fill_keys(mb_str_split($chars), $letter))
            ->all();

        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(strtr($value, $ascii))), '-');
    }

    // FNV-1a 32-bit in base 36, as shortHash() in resources/js/utils/naming.js.
    public function shortHash(string $value): string
    {
        return str_pad(base_convert(hash('fnv1a32', $value), 16, 36), 7, '0', STR_PAD_LEFT);
    }

    public function stableId(string $prefix, ?string $name = null, ?string $suffix = null): string
    {
        $name = $name === null ? null : $this->slugPart($this->idSeparators($name));
        $name = $name === '' ? null : $name;
        $scope = $this->isRenderingLivewire() ? $this->livewireComponent()?->getId() : null;
        // Inside Livewire, an id without a name comes from where its tag is written, not from a count of the ones
        // before it: the morph keys elements by id, and a field shown by @if above would replace every one after it.
        $place = $scope !== null && $name === null ? $this->shortHash(implode('/', static::$tagPath)) : null;
        $counts = $this->state('ids');
        $key = $prefix.'|'.$scope.'|'.($name ?? $place).'|'.$suffix;

        do {
            $count = $counts[$key] = ($counts[$key] ?? 0) + 1;
            $id = $this->elementId(
                prefix: $scope ? "{$prefix}-{$scope}" : $prefix,
                name: $name ?? $place ?? (string) $count,
                suffix: implode('-', array_filter([($name ?? $place) !== null && $count > 1 ? $count : null, $suffix])),
            );
        } while (isset($counts['#'.$id]));

        $counts['#'.$id] = true;

        return $id;
    }
}
