<?php

namespace TALLKit\Concerns;

use Illuminate\View\ComponentAttributeBag;
use TALLKit\View\ClassBuilder;
use TALLKit\View\TranslatedText;

trait InteractsWithAttributes
{
    public function isAttributeEnabled(mixed $value): bool
    {
        return ! in_array($value, [null, false, '', '0', 0, 'false'], true);
    }

    // `clearable` shows the button; a string in it was its label before `clearable:label`, still read unless it reads
    // as a boolean ("true", "false").
    public function clearableEnabled(mixed $clearable, bool $default = false): bool
    {
        return $clearable === null ? $default : $this->isAttributeEnabled($clearable);
    }

    public function clearableLabel(mixed $clearable, mixed $label = null, mixed $default = null): mixed
    {
        $text = $clearable instanceof TranslatedText ? $clearable->toHtml() : $clearable;
        $legacy = is_string($text) && ! in_array(strtolower(trim($text)), ['true', 'false', '1', '0'], true) ? $clearable : null;

        return $this->stringOr($label) ?? $this->stringOr($legacy) ?? $default;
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

    public function withDescribedBy(ComponentAttributeBag $attributes, ?string ...$ids): ComponentAttributeBag
    {
        if (array_filter($ids) === []) {
            return $attributes;
        }

        return $attributes->except('aria-describedby')->merge([
            'aria-describedby' => $this->describedBy($attributes->get('aria-describedby'), ...$ids),
        ]);
    }

    public function describedBy(?string ...$ids): ?string
    {
        $list = ClassBuilder::normalize(implode(' ', $ids));

        return $list !== '' ? $list : null;
    }
}
