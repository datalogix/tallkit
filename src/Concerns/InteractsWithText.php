<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\View\ComponentSlot;
use Livewire\Features\SupportSlots\Slot as LivewireSlot;
use Livewire\Features\SupportSlots\SlotProxy;
use TALLKit\View\TranslatedText;

trait InteractsWithText
{
    public function translate(mixed $text, array $replace = []): mixed
    {
        if (! is_string($text) || $text === '') {
            return $text;
        }

        $translated = __($text, $replace);

        return is_string($translated) ? $translated : $text;
    }

    public function translated(string $text): TranslatedText
    {
        return new TranslatedText($text);
    }

    public function untranslated(mixed $value): mixed
    {
        return (is_string($value) && $value !== '') || is_int($value) || is_float($value) ? $this->translated((string) $value) : $value;
    }

    protected function toText(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Htmlable => html_entity_decode(strip_tags($value->toHtml()), ENT_QUOTES | ENT_HTML5),
            is_string($value), is_int($value), is_float($value) => (string) $this->translate((string) $value),
            default => $value,
        };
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

    public function hasContent(mixed ...$values): bool
    {
        foreach ($values as $value) {
            $filled = match (true) {
                $this->isSlot($value) => $value->hasActualContent($this->withoutComments(...)),
                $value instanceof LivewireSlot, $value instanceof SlotProxy => $this->withoutComments($value->toHtml()) !== '',
                default => $value !== false && filled($value),
            };

            if ($filled) {
                return true;
            }
        }

        return false;
    }

    // What sits between the markers of an empty @island or Livewire slot is what Livewire replaces when it fills it and
    // keeps when a render skips it: a view puts its default there. Split with what the slot prints around the markers
    // (Livewire's @if markers), so the render that skips it finds them at the same place among the siblings.
    /** @return array{0: HtmlString, 1: HtmlString} */
    public function fragmentMarkers(mixed $slot): array
    {
        $html = $slot instanceof Htmlable && str_contains($markup = $slot->toHtml(), 'FRAGMENT:') && ! $this->hasContent($slot) ? $markup : '';

        if ($html === '' || ! preg_match('/^([\s\S]*?<!--\[if FRAGMENT:(?:(?!-->).)*-->)[\s\S]*?(<!--\[if ENDFRAGMENT:(?:(?!-->).)*-->[\s\S]*)$/', $html, $match)) {
            return [new HtmlString(''), new HtmlString('')];
        }

        return [new HtmlString($match[1]), new HtmlString($match[2])];
    }

    public function slotOr(mixed $slot, mixed $default): mixed
    {
        if ($this->hasContent($slot)) {
            return $slot;
        }

        [$open, $close] = $this->fragmentMarkers($slot);

        if ($open->isEmpty()) {
            return $default;
        }

        $html = match (true) {
            $default instanceof Htmlable => $default->toHtml(),
            is_string($default), is_int($default), is_float($default) => e($this->translate((string) $default)),
            default => '',
        };

        // A slot, as the one it stands for: it beats the same prop forwarded in a bag.
        return new ComponentSlot($open.$html.$close);
    }

    // A wrapper shown only with content still shows for an empty @island or child slot: Livewire fills it there later,
    // and the render that skips it puts its markers in the same place.
    public function rendersSlot(mixed $slot): bool
    {
        return $this->hasContent($slot) || $this->fragmentMarkers($slot)[0]->isNotEmpty();
    }

    // A Livewire fragment marker in skip mode stands for content the update didn't render again (a skipped @island or
    // slot): it counts as content. One in morph mode wraps what was rendered, so only what sits between counts.
    protected function withoutComments(string $html): string
    {
        return trim((string) preg_replace([
            '/<!--(?!\[if (?:END)?FRAGMENT:)[\s\S]*?-->/',
            '/<!--\[if (?:END)?FRAGMENT:(?:(?!-->).)*?\bmode=morph\b(?:(?!-->).)*-->/s',
        ], '', $html));
    }

    public function isSlot(mixed $slot): bool
    {
        return $slot instanceof ComponentSlot;
    }

    public function stringOr(mixed $value, mixed $default = null): mixed
    {
        $text = $value instanceof TranslatedText ? $value->toHtml() : $value;

        return is_string($text) && trim($text) !== '' ? $value : $default;
    }

    public function jsTranslate(string $text, array $replace): HtmlString
    {
        $values = collect($replace)
            ->map(fn (string $expression, string $key) => Js::from($key).': '.$expression)
            ->implode(', ');

        return new HtmlString('$'.self::PREFIX.'.format('.Js::from($this->translate($text)).', { '.$values.' })');
    }

    public function jsTranslateChoice(string $text, string $count, array $replace = []): HtmlString
    {
        $values = collect($replace)
            ->map(fn (string $expression, string $key) => Js::from($key).': '.$expression)
            ->implode(', ');

        return new HtmlString('$'.self::PREFIX.'.choice('.Js::from($this->translate($text)).', '.$count.', { '.$values.' }, '.Js::from(app()->getLocale()).')');
    }
}
