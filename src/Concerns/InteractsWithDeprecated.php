<?php

namespace TALLKit\Concerns;

use Illuminate\View\ComponentAttributeBag;

// What the views of v1.3 and earlier called, so app overrides copied from them keep rendering until they are updated.
trait InteractsWithDeprecated
{
    /** @deprecated Use shiftSize(). */
    public function adjustSize(?string $size = null, int $move = -1): string
    {
        return $this->shiftSize($size, $move);
    }

    /** @deprecated Use sizeScaleClass(). */
    public function generateClassBySize(?string $size, string $name, array $values): string
    {
        return $this->sizeScaleClass($size, $name, $values);
    }

    /** @deprecated Use elementId(), or randomId() without a name. */
    public function generateId(?string $prefix = null, ?string $name = null, ?string $suffix = null): string
    {
        return $name === null ? $this->randomId($prefix, $suffix) : $this->elementId($prefix, $name, $suffix);
    }

    /** @deprecated Use isRenderingLivewire(). */
    public function inLivewire(): bool
    {
        return $this->isRenderingLivewire();
    }

    /** @deprecated Use unlessWireModel(). */
    public function unlessLivewire(mixed $value, ?ComponentAttributeBag $attributes = null, mixed $wireModel = null): mixed
    {
        return $this->unlessWireModel($value, $attributes, $wireModel);
    }

    /** @deprecated Use stringOr(). */
    public function stringValue(mixed $value, mixed $default = null): mixed
    {
        return $this->stringOr($value, $default);
    }

    /** @deprecated Use pullStepperPosition(). */
    public function resetStepperPosition(): int
    {
        return $this->pullStepperPosition();
    }

    /** @deprecated Use solidBackground($color, interactive: true). */
    public function interactiveBackground(?string $color): ?string
    {
        return $this->solidBackground($color, interactive: true);
    }

    /** @deprecated */
    public function textStrong(?string $color): ?string
    {
        return $this->colorClass($color, 'text-(--tallkit-solid)');
    }

    /** @deprecated */
    public function gapInline(?string $size = null, ?string $mode = null): string
    {
        return $this->scaledClass('gap-x', $this->spacingScale(), $size, $mode);
    }
}
