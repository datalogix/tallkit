<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;

trait InteractsWithAttributes
{
    public function isAttributeEnabled(mixed $value): bool
    {
        return ! in_array($value, [null, false, '', '0', 0, 'false'], true);
    }

    public function attributesMerge(array|ComponentAttributeBag|null ...$sets): ComponentAttributeBag
    {
        $attributes = null;
        // The first bag's class: Blaze's BlazeAttributeBag stays one.
        $class = ComponentAttributeBag::class;

        foreach ($sets as $set) {
            if ($set instanceof ComponentAttributeBag) {
                $class = $set::class;

                break;
            }
        }

        foreach ($sets as $set) {
            if ($set === null) {
                continue;
            }

            $values = array_filter(
                $set instanceof ComponentAttributeBag ? $set->getAttributes() : $set,
                static fn (mixed $value): bool => $value !== null,
            );

            $attributes = $attributes === null
                ? new $class($values)
                : (new $class($values))->merge($attributes->getAttributes(), escape: false);
        }

        return $attributes ?? new $class;
    }

    public function attributesFromItem(mixed $item, string $key = 'label'): array
    {
        if ($item instanceof ComponentAttributeBag) {
            return $item->getAttributes();
        }

        return array_map(
            static fn (mixed $value): mixed => is_string($value) ? e($value) : $value,
            is_array($item) ? $item : [$key => $item],
        );
    }

    public function isSlot(mixed $slot): bool
    {
        return $slot instanceof ComponentSlot;
    }

    public function hasContent(mixed ...$values): bool
    {
        foreach ($values as $value) {
            if ($this->isSlot($value) ? $value->hasActualContent() : $value !== false && filled($value)) {
                return true;
            }
        }

        return false;
    }

    public function stringValue(mixed $value, mixed $default = null): mixed
    {
        return is_string($value) && $value !== '' ? $value : $default;
    }

    /**
     * The text of the first value that has some, for an accessible name: a string is text and is translated,
     * a slot or other HTML loses its tags and entities. Empty when none has text.
     */
    public function plainText(mixed ...$values): string
    {
        foreach ($values as $value) {
            $text = match (true) {
                $value instanceof Htmlable => html_entity_decode(strip_tags($value->toHtml()), ENT_QUOTES | ENT_HTML5),
                is_string($value), is_int($value), is_float($value) => (string) $this->translate((string) $value),
                default => '',
            };

            if (($text = trim($text)) !== '') {
                return $text;
            }
        }

        return '';
    }
}
