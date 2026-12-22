<?php

namespace TALLKit\Concerns;

trait InteractsWithElement
{
    /**
     * Internal: the props of tk:element that a view declares with ...TALLKit::elementProps() and forwards with
     * withElementProps(); PropsCompiler writes them out as literal keys for Blaze.
     */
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
     * Internal: joins the parts of an element (icon, prefix, content, suffix...) with one space, each trimmed, so the
     * line breaks of the template don't show under whitespace-pre-line. The morph markers Livewire puts around each
     * conditional (empty comments) are kept but don't count: the whitespace next to them at the edges of a part goes
     * too, and a part that only has markers adds no space.
     */
    public function joinParts(string ...$parts): string
    {
        $html = '';
        $separator = '';

        foreach ($parts as $part) {
            $head = $tail = '';
            $part = trim($part);

            while (str_starts_with($part, '<!--[if ') && ($marker = $this->morphMarkerAt($part, start: true)) !== null) {
                $head .= $marker;
                $part = ltrim(substr($part, strlen($marker)));
            }

            while (str_ends_with($part, '<![endif]-->') && ($marker = $this->morphMarkerAt($part, start: false)) !== null) {
                $tail = $marker.$tail;
                $part = rtrim(substr($part, 0, -strlen($marker)));
            }

            if ($part === '') {
                $html .= $head.$tail;

                continue;
            }

            $html .= $separator.$head.$part.$tail;
            $separator = ' ';
        }

        return $html;
    }

    private function morphMarkerAt(string $html, bool $start): ?string
    {
        foreach (['<!--[if BLOCK]><![endif]-->', '<!--[if ENDBLOCK]><![endif]-->'] as $marker) {
            if ($start ? str_starts_with($html, $marker) : str_ends_with($html, $marker)) {
                return $marker;
            }
        }

        return null;
    }
}
