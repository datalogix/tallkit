<?php

namespace TALLKit\Concerns;

use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;
use TALLKit\View\TranslatedText;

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
        $text = $value instanceof TranslatedText ? $value->toHtml() : $value;

        return is_string($text) && trim($text) !== '' ? $value : $default;
    }

    public function plainText(mixed ...$values): string
    {
        foreach ($values as $value) {
            $text = $this->toText($value);

            if (is_string($text) && ($text = trim($text)) !== '') {
                return $text;
            }
        }

        return '';
    }
}
