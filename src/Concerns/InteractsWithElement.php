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

    // SortableJS slides the rows it moves for 150ms (x-sort's default), unless the user asked for reduced motion.
    public function sortAnimation(): string
    {
        return "matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 150";
    }
}
