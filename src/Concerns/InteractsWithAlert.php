<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Session;

trait InteractsWithAlert
{
    /**
     * Flashes an alert that tk:alert.session shows. A string message or title is a translation key, translated when
     * the alert renders; an Htmlable (TALLKit::translated(), an HtmlString) is shown as is.
     */
    public function alert(
        null|string|array|Htmlable $message = null,
        ?string $type = null,
        ?string $variant = null,
        string|bool|null $icon = null,
        string|bool|null $border = null,
        null|string|Htmlable $title = null,
        string|bool|null $closable = null,
        int|bool|null $duration = null,
        ?string $size = null,
        ?string $name = null,
        string|bool|null $progress = null,
        ?bool $pauseOnHover = null,
    ): ?object {
        if (func_num_args() === 0) {
            return $this->withTypeProxy('alert');
        }

        if ((blank($message) && blank($title)) || ! $this->isSessionStarted()) {
            return null;
        }

        $key = $name ?? 'status';

        // The session keeps strings: an Htmlable goes as its HTML, which tk:alert.session shows as is, and the other
        // text then goes translated and escaped, as toast() does.
        $html = $message instanceof Htmlable || $title instanceof Htmlable;
        $content = fn (mixed $value) => match (true) {
            $value instanceof Htmlable => $value->toHtml(),
            $html && is_string($value) => e($this->translate($value)),
            default => $value,
        };

        $alert = [
            'message' => $content($message),
            'type' => $type,
            'variant' => $variant,
            'icon' => $icon,
            'border' => $border,
            'title' => $content($title),
            'closable' => $closable,
            'duration' => $duration,
            'size' => $size,
            'progress' => $progress,
            'pauseOnHover' => $pauseOnHover,
        ] + ($html ? ['html' => true] : []);

        // Only this request's alerts: one flashed by the previous request shows on this page, not on the next too.
        $previous = in_array($key, (array) Session::get('_flash.new', []), true) ? Session::get($key) : null;

        Session::flash($key, match (true) {
            $previous === null => $alert,
            is_array($previous) && array_is_list($previous) => [...$previous, $alert],
            default => [$previous, $alert],
        });

        return null;
    }
}
