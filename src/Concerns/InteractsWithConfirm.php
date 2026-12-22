<?php

namespace TALLKit\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;

/**
 * The `confirm` of tk:element: a click that asks through tallkit.confirm() before doing anything.
 */
trait InteractsWithConfirm
{
    /**
     * Internal: the options tallkit.confirm() gets from a `confirm`: true for the default question, a string for the
     * message, or an array of title, message, confirm, cancel and danger. The texts are translated, except a
     * TALLKit::translated() one; null asks nothing.
     *
     * @return array{danger: bool, title?: string, message?: string, confirm?: string, cancel?: string}|null
     */
    public function confirmOptions(mixed $confirm, bool $danger = false): ?array
    {
        $options = $this->confirmArray($confirm);

        if ($options === null) {
            return null;
        }

        foreach (array_intersect_key($options, array_flip(['title', 'message', 'confirm', 'cancel'])) as $key => $text) {
            $options[$key] = (string) $this->toText($text);
        }

        return ['danger' => (bool) ($options['danger'] ?? $danger)] + $options;
    }

    /**
     * Internal: $attributes with their `confirm` asking with a danger look: for a danger button or menu item. A confirm
     * that sets danger itself keeps it.
     */
    public function withDangerConfirm(ComponentAttributeBag $attributes): ComponentAttributeBag
    {
        $options = $this->confirmArray($attributes->get('confirm'));

        return $options === null ? $attributes : $attributes->except('confirm')->merge(['confirm' => $options + ['danger' => true]], escape: false);
    }

    /**
     * Internal: the attributes of an element whose click asks first: everything the click would do (its own x-on:click,
     * the action or wire:click, following the link, submitting the form) runs only once the user confirms. The action
     * and wire:navigate are then left out of the element: the caller drops them.
     *
     * @param  array<string, mixed>  $options  What confirmOptions() gave.
     * @param  string  $as  The element's tag: a, button...
     * @param  bool  $navigable  Whether the link would have had wire:navigate.
     */
    public function withConfirm(ComponentAttributeBag $attributes, array $options, string $as, ?string $type = null, ?string $action = null, bool $navigable = false): ComponentAttributeBag
    {
        // With its modifiers (x-on:click.stop, wire:click.prevent), but not the clicks that listen elsewhere.
        $clickKey = collect(array_keys($attributes->getAttributes()))
            ->first(fn ($key) => preg_match('/^(x-on:click|@click)(\.|$)/', $key) && ! preg_match('/\.(outside|away|window|document)(\.|$)/', $key));
        $wireKey = $as === 'button' && $action === null ? array_key_first($attributes->whereStartsWith('wire:click')->getAttributes()) : null;
        // The bag's values are HTML already; $action, a prop, is text.
        $call = $as === 'button' ? ($action !== null ? e($action) : ($wireKey ? $attributes->get($wireKey) : null)) : null;
        $isSubmit = $as === 'button' && $type === 'submit';

        $then = array_filter([
            // As Alpine runs it: an expression that is a function ("remove") is called.
            $clickKey ? 'Alpine.evaluate($el, '.Js::from(html_entity_decode((string) $attributes->get($clickKey), ENT_QUOTES)).', { scope: { $event }, params: [$event] })' : null,
            $call ? $this->confirmedCall($call) : null,
            $as === 'a' ? $this->confirmedFollow($navigable) : null,
            $isSubmit ? '$el.form?.requestSubmit($el)' : null,
        ]);

        // A link and a submit button would act before the question is answered: their default is prevented. The
        // .prevent and .stop the replaced clicks had stay on the one that asks.
        $modifiers = collect([$clickKey, $wireKey])->filter()
            ->flatMap(fn ($key) => array_slice(explode('.', $key), 1))
            ->intersect(['prevent', 'stop'])
            ->when($as === 'a' || $isSubmit, fn ($modifiers) => $modifiers->push('prevent'))
            ->unique()
            ->sort()
            ->values();
        $click = $modifiers->prepend('x-on:click')->implode('.');

        return $attributes
            ->except(array_filter([$clickKey, $wireKey]))
            ->merge(array_filter([
                // The click needs Alpine: an element outside any x-data gets a scope of its own.
                'x-data' => $attributes->has('x-data') ? null : '',
                $click => '$tallkit.confirm('.Js::from($options).').then((confirmed) => confirmed && (() => { '.implode('; ', $then).' })())',
            ], fn ($value) => $value !== null), escape: false);
    }

    /**
     * A `confirm` as an array: true is no option of its own, a string or an Htmlable the message. Null asks nothing.
     *
     * @return array<string, mixed>|null
     */
    protected function confirmArray(mixed $confirm): ?array
    {
        return match (true) {
            $confirm === null, $confirm === false, $confirm === '' => null,
            is_array($confirm) => $confirm,
            is_string($confirm), $confirm instanceof Htmlable => ['message' => $confirm],
            default => [],
        };
    }

    /**
     * The Livewire call of an action, through $wire: "delete(1)", or "$refresh" written without parentheses.
     */
    protected function confirmedCall(string $call): string
    {
        return '$wire.'.$call.(Str::endsWith(trim($call), ')') ? '' : '()');
    }

    /**
     * Following the link where tk:element would have sent it: a new tab for target="_blank", Livewire.navigate for a
     * $navigable link of this site, a page load otherwise. wire:navigate itself runs on mousedown, before the question.
     */
    protected function confirmedFollow(bool $navigable): string
    {
        return "((el) => el.target === '_blank' ? window.open(el.href, '_blank', 'noopener') : (".Js::from($navigable).' && window.Livewire && el.origin === window.location.origin ? Livewire.navigate(el.href) : window.location.assign(el.href)))($el)';
    }
}
