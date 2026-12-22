<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\View\ComponentAttributeBag;

trait InteractsWithTooltip
{
    /**
     * Internal: the data attributes of a tooltip from its text and the bag's tooltip:* options, for withTooltip(). The
     * text is translated; describedBy is its id when the tooltip adds to $name (the element's accessible name) and is
     * not open="manual", null when it repeats it or with $isName; html is set when the translated text or an Htmlable
     * has tags. Empty for no text.
     *
     * @return array{attributes: array<string, mixed>, describedBy: ?string, html: ?string}
     */
    public function parseTooltip(mixed $tooltip, ComponentAttributeBag $attributes, ?string $name = null, bool $isName = false): array
    {
        [$text, $html] = $this->tooltipContent($tooltip);

        if ($text === null) {
            return ['attributes' => [], 'describedBy' => null, 'html' => null];
        }

        $options = $attributes->prefixed('tooltip:');
        $mode = $options->get('open');
        $kbd = is_string($kbd = $options->get('kbd')) && $kbd !== '' ? $kbd : null;
        $delay = $options->get('delay');
        $describes = ! $isName && $mode !== 'manual' && $this->normalizeTooltipText($text) !== $this->normalizeTooltipText((string) $name);
        $id = $this->generateId('tip', $this->shortHash($text."\n".$kbd, 10));
        $arrow = $options->get('arrow');
        $noArrow = $options->get('no-arrow');

        if ($this->isAttributeEnabled($noArrow)) {
            $arrow = false;
        }

        return [
            'attributes' => array_filter([
                $this->dataKey('tooltip') => $text,
                $this->dataKey('tooltip-id') => $describes ? $id : null,
                $this->dataKey('tooltip-position') => $options->get('position'),
                $this->dataKey('tooltip-align') => $options->get('align'),
                $this->dataKey('tooltip-delay') => $this->toMilliseconds($delay, null),
                $this->dataKey('tooltip-variant') => $options->get('variant'),
                $this->dataKey('tooltip-color') => $options->get('color'),
                $this->dataKey('tooltip-size') => $options->get('size'),
                $this->dataKey('tooltip-arrow') => $arrow === null ? null : ($this->isAttributeEnabled($arrow) ? 'true' : 'false'),
                $this->dataKey('tooltip-kbd') => $kbd,
                $this->dataKey('tooltip-open') => $mode,
                $this->dataKey('tooltip-class') => $options->get('class'),
            ], fn ($value) => $value !== null && $value !== false),
            'describedBy' => $describes ? $id : null,
            'html' => $html,
        ];
    }

    protected function tooltipContent(mixed $tooltip): array
    {
        if ($tooltip === null || $tooltip === false || $tooltip === true || $tooltip === '') {
            return [null, null];
        }

        if ($tooltip instanceof Htmlable) {
            $html = trim($tooltip->toHtml());
        } elseif (is_string($tooltip) || is_numeric($tooltip)) {
            $translated = (string) $this->translate((string) $tooltip);
            $html = $translated !== (string) $tooltip ? $translated : null;

            if ($html === null) {
                return [(string) $tooltip, null];
            }
        } else {
            return [null, null];
        }

        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));

        if ($text === '') {
            return [null, null];
        }

        return [$text, $html !== strip_tags($html) ? $html : null];
    }

    protected function normalizeTooltipText(string $text): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5))));
    }

    /**
     * Internal: the bag without its tooltip:* attributes and with the parseTooltip() result merged, its id added to
     * aria-describedby unless $describe is false.
     */
    public function withTooltip(ComponentAttributeBag $attributes, array $tooltip, bool $describe = true): ComponentAttributeBag
    {
        if ($tooltip['attributes'] === [] && ! $tooltip['describedBy'] && ! preg_grep('/^tooltip:/', array_keys($attributes->getAttributes()))) {
            return $attributes;
        }

        $attributes = $attributes->whereDoesntStartWith(['tooltip:'])->merge($tooltip['attributes']);

        return $describe ? $this->withDescribedBy($attributes, $tooltip['describedBy']) : $attributes;
    }

    /**
     * Adds ids to the bag's aria-describedby, after the ones it has: blank ids are skipped and each id is kept once.
     */
    public function withDescribedBy(ComponentAttributeBag $attributes, ?string ...$ids): ComponentAttributeBag
    {
        if (array_filter($ids) === []) {
            return $attributes;
        }

        return $attributes->except('aria-describedby')->merge([
            'aria-describedby' => $this->describedBy($attributes->get('aria-describedby'), ...$ids),
        ]);
    }

    /**
     * An aria-describedby value from lists of ids ('a b', null, 'c'): blank ones skipped, each id once; null when
     * there is none.
     */
    public function describedBy(?string ...$ids): ?string
    {
        $list = implode(' ', array_unique(preg_split('/\s+/', implode(' ', $ids), -1, PREG_SPLIT_NO_EMPTY)));

        return $list !== '' ? $list : null;
    }
}
