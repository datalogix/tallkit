<?php

namespace TALLKit\View;

use Illuminate\Support\Traits\Conditionable;
use Stringable;

class ClassBuilder implements Stringable
{
    use Conditionable;

    protected array $classes = [];

    public function __construct(null|array|string $classes = null)
    {
        if ($classes) {
            $this->add($classes);
        }
    }

    public function add(...$classes)
    {
        array_push($this->classes, ...static::flatten($classes));

        return $this;
    }

    // The class names joined as given, not split nor deduplicated: cheap enough for a cache key.
    public static function join(array $classes): string
    {
        return implode(' ', static::flatten($classes));
    }

    public static function normalize(string $classes): string
    {
        return implode(' ', array_unique(preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY)));
    }

    protected static function flatten(array $classes): array
    {
        $names = [];

        foreach ($classes as $key => $value) {
            if (is_string($key)) {
                if ($value) {
                    $names[] = $key;
                }
            } elseif (is_array($value)) {
                array_push($names, ...static::flatten($value));
            } elseif ($value !== null && ! is_bool($value)) {
                $names[] = (string) $value;
            }
        }

        return $names;
    }

    public function __toString(): string
    {
        return static::normalize(implode(' ', $this->classes));
    }
}
