<?php

namespace TALLKit\View;

use Illuminate\Contracts\Support\CanBeEscapedWhenCastToString;
use Illuminate\Contracts\Support\Htmlable;
use Stringable;

/**
 * A text already translated, as HTML: TALLKit::translate() and the components that translate the texts they
 * receive keep it as is. Blade escapes a bound attribute by casting it to a string, unless it implements
 * CanBeEscapedWhenCastToString, so it reaches the child component's bag as this object, not as a string.
 */
class TranslatedText implements CanBeEscapedWhenCastToString, Htmlable, Stringable
{
    public function __construct(protected string $text) {}

    public function toHtml(): string
    {
        return e($this->text);
    }

    // Always escaped: the text is never HTML.
    public function escapeWhenCastingToString($escape = true): static
    {
        return $this;
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }
}
