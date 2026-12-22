<?php

namespace TALLKit\Concerns;

use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;

trait InteractsWithAttributes
{
    public function isAttributeEnabled(mixed $value): bool
    {
        return ! in_array($value, [null, false, '', '0', 0, 'false'], true);
    }

    /**
     * One attribute bag from arrays and bags, in order: a later set's value wins over an earlier one's, classes are
     * joined, and null values (and null sets) are left out, so a key is only sent when it has a value:
     * attributesMerge(['type' => 'button', 'class' => 'a'], $bag, ['x-bind:hidden' => $hidden ? '...' : null]).
     * The values are written as given (not escaped), as a bag holds HTML.
     */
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

    /**
     * The value when it is a string with some text, as written; $default otherwise (null, true, an array, "" or
     * only spaces): a prop that takes a text or a boolean, such as clearable="Clear all".
     */
    public function stringValue(mixed $value, mixed $default = null): mixed
    {
        return is_string($value) && trim($value) !== '' ? $value : $default;
    }

    /**
     * The text of the first value that has some, for an accessible name: a string is text and is translated,
     * a slot or other HTML loses its tags and entities. Empty when none has text.
     */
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
