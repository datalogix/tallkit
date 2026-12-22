<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Session;

trait InteractsWithToast
{
    /**
     * Shows a toast: in a Livewire component it is sent with the response, else it is flashed to the session for the
     * next page. A string message or title is a translation key, translated here; an Htmlable is shown as HTML, as is.
     * With no arguments it returns the proxy for toast()->success('Saved'), ->error(...) and toast()->close($id); else
     * null. A method action needs a Livewire component and is dropped from a flashed toast.
     */
    public function toast(
        null|string|Htmlable $message = null,
        null|string|Htmlable $title = null,
        ?string $type = null,
        int|bool|null $duration = null,
        ?string $position = null,
        ?bool $progress = null,
        ?string $size = null,
        ?bool $invert = null,
        ?array $actions = null,
        ?string $id = null,
    ): ?object {
        if (func_num_args() === 0) {
            return $this->withTypeProxy('toast');
        }

        $html = $message instanceof Htmlable || $title instanceof Htmlable;
        $message = $this->toastContent($message, $html);
        $title = $this->toastContent($title, $html);
        $html = $html ?: null;

        $component = $this->livewireComponent();

        if ($actions !== null && $component) {
            $actions = array_map(fn (array $action) => isset($action['method']) ? [...$action, 'component' => $action['component'] ?? $component->getId()] : $action, $actions);
        }

        $toast = array_filter(
            compact('message', 'title', 'type', 'duration', 'position', 'progress', 'size', 'invert', 'actions', 'id', 'html'),
            fn ($value) => $value !== null,
        );

        $component ? $component->js('$tallkit.toast', $toast) : $this->flashToast($toast);

        return null;
    }

    // A string is a translation key, translated here (escaped when the toast is HTML); an Htmlable is shown as is.
    protected function toastContent(null|string|Htmlable $value, bool $html): ?string
    {
        return match (true) {
            $value instanceof Htmlable => $value->toHtml(),
            $value === null => null,
            $html => e($this->translate($value)),
            default => $this->translate($value),
        };
    }

    protected function toastSessionKey(): string
    {
        return $this->storageKey('toasts');
    }

    /**
     * Internal: adds a toast to the session's flash for the next page, after the ones not yet shown (the last 10 kept),
     * without its method actions. Nothing without a started session.
     */
    public function flashToast(array $toast): void
    {
        if (! $this->isSessionStarted()) {
            return;
        }

        // Flashed, the toast shows on a page without its component: a method action would do nothing.
        if (isset($toast['actions'])) {
            $toast['actions'] = array_values(array_filter((array) $toast['actions'], fn ($action) => ! isset($action['method'])));

            if ($toast['actions'] === []) {
                unset($toast['actions']);
            }
        }

        // Earlier unshown toasts stay: the request that flashed them may have returned JSON, which doesn't pull them.
        Session::flash($this->toastSessionKey(), array_slice([...(array) Session::get($this->toastSessionKey(), []), $toast], -10));
    }

    /**
     * Internal: the flashed toasts, taken out of the session so each shows once; empty without a started session.
     */
    public function pullFlashedToasts(): array
    {
        if (! $this->isSessionStarted()) {
            return [];
        }

        return (array) Session::pull($this->toastSessionKey(), []);
    }

    protected function toastClose(string $id)
    {
        return $this->livewireComponent()?->js('$tallkit.toast().close', $id);
    }
}
