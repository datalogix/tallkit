<?php

namespace TALLKit\Livewire;

use Livewire\Mechanisms\HandleComponents\HandleComponents;
use TALLKit\TALLKit;

use function Livewire\before;
use function Livewire\on;
use function Livewire\store;

class ToastRedirects
{
    /**
     * Internal: when a Livewire request redirects, or a first render does, flashes the toasts and modal openings its
     * components sent, so they show on the next page instead of leaving with this one.
     */
    public static function register()
    {
        // On a redirect, the toasts and modals of every component (the redirecting one too) would leave with the page.
        on('response', fn () => function ($payload) {
            if (! collect($payload['components'] ?? [])->contains(fn ($component) => isset($component['effects']['redirect']))) {
                return $payload;
            }

            foreach ($payload['components'] as &$component) {
                if (isset($component['effects'])) {
                    $component['effects'] = static::flashEffects($component['effects']);
                }
            }

            return $payload;
        });

        // A first-render redirect aborts the page (SupportRedirects::dehydrate): its effects never reach a browser.
        before('dehydrate', function ($component) {
            if (! store($component)->get('redirect') || app('livewire')->isLivewireRequest()) {
                return;
            }

            // The stack holds this component and the parents still mounting; the abort skips their dehydrate.
            foreach (HandleComponents::$componentStack as $stacked) {
                static::flashEffects([
                    'xjs' => store($stacked)->get('js', []),
                    'dispatches' => array_map(fn ($event) => $event->serialize(), store($stacked)->get('dispatched', [])),
                ]);
            }
        });
    }

    protected static function flashEffects(array $effects): array
    {
        $tallkit = app(TALLKit::class);
        $isToast = fn ($js) => is_array($js) && ($js['expression'] ?? null) === '$tallkit.toast'
            && is_array($options = $js['params'][0] ?? null) && ! array_is_list($options);
        $isModal = fn ($event) => is_array($event) && ($event['name'] ?? null) === $tallkit->eventName('modal-show');

        foreach (array_filter((array) ($effects['xjs'] ?? []), $isToast) as $js) {
            $tallkit->flashToast($js['params'][0]);
        }

        foreach (array_filter((array) ($effects['dispatches'] ?? []), $isModal) as $event) {
            if (filled($name = $event['params']['name'] ?? null)) {
                $tallkit->flashModal((string) $name);
            }
        }

        foreach (['xjs' => $isToast, 'dispatches' => $isModal] as $key => $isFlashed) {
            if (isset($effects[$key])) {
                $effects[$key] = array_values(array_filter((array) $effects[$key], fn ($item) => ! $isFlashed($item)));
            }
        }

        return $effects;
    }
}
