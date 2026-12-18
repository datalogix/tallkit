<?php

namespace TALLKit\Concerns;

trait InteractsWithElement
{
    public function elementProps(): array
    {
        return [
            'ariaLabel' => null,
            'iconDot' => null,
            'label' => null,
            'icon' => null,
            'prefix' => null,
            'suffix' => null,
            'iconTrailing' => null,
            'badge' => null,
            'prepend' => null,
            'append' => null,
            'kbd' => null,
        ];
    }

    /**
     * Whether a control takes the minimum touch target: its own touch prop, else config('tallkit.touch_target').
     */
    public function touchTarget(mixed $touch = null): bool
    {
        return $touch === null
            ? (bool) config('tallkit.touch_target', false)
            : $this->isAttributeEnabled($touch);
    }
}
