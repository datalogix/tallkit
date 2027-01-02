<?php

namespace TALLKit\View;

use Illuminate\Contracts\Support\CanBeEscapedWhenCastToString;
use Illuminate\Contracts\Support\Htmlable;
use Stringable;

class TranslatedText implements CanBeEscapedWhenCastToString, Htmlable, Stringable
{
    public function __construct(protected string $text) {}

    public function toHtml(): string
    {
        return e($this->text);
    }

    public function escapeWhenCastingToString($escape = true): static
    {
        return $this;
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }
}
