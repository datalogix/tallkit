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
    /**
     * $text is plain text already translated: it is escaped on output, never read as HTML.
     */
    public function __construct(protected string $text) {}

    /**
     * The text escaped, so an Htmlable consumer (Blade's {{ }}, a slot check, TALLKit::toText()) gets HTML for the text
     * as written.
     */
    public function toHtml(): string
    {
        return e($this->text);
    }

    /**
     * Ignores Blade's request to escape when it casts a bound attribute: toHtml() always escapes, and returning the
     * object keeps the mark through the child component's bag.
     */
    public function escapeWhenCastingToString($escape = true): static
    {
        return $this;
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }
}
