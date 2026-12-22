<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Facades\Session;
use TALLKit\TALLKit;

trait InteractsWithModal
{
    /**
     * Opens or closes the tk:modal named $name: modal('edit')->show() / ->close(). Inside a Livewire component it
     * dispatches the modal event (with $scope, only the modals that component renders answer); outside one, show()
     * flashes the name to the session so the modal opens on the next page rendered.
     */
    public function modal(string $name, bool $scope = false): object
    {
        return new class($this, $name, $scope)
        {
            public function __construct(
                protected TALLKit $tallkit,
                protected string $name,
                protected bool $scope
            ) {}

            /**
             * Opens the modal, or outside Livewire flashes it for the next page.
             */
            public function show(): void
            {
                $component = $this->tallkit->livewireComponent();

                if (! $component) {
                    $this->tallkit->flashModal($this->name);

                    return;
                }

                $component->dispatch(
                    $this->tallkit->eventName('modal-show'),
                    name: $this->name,
                    scope: $this->scope ? $component->getId() : null
                );
            }

            /**
             * Closes the modal, or outside Livewire drops this request's flash of it (a flash from an earlier request
             * still opens).
             */
            public function close(): void
            {
                $component = $this->tallkit->livewireComponent();

                if (! $component) {
                    $this->tallkit->forgetFlashedModal($this->name);

                    return;
                }

                $component->dispatch(
                    $this->tallkit->eventName('modal-close'),
                    name: $this->name,
                    scope: $this->scope ? $component->getId() : null
                );
            }
        };
    }

    /**
     * All the open modals, for modals()->close(): inside Livewire it closes every one on the page; outside, it forgets
     * the modals this request flashed.
     */
    public function modals(): object
    {
        return new class($this)
        {
            public function __construct(
                protected TALLKit $tallkit,
            ) {}

            /**
             * Closes every open modal, or outside Livewire forgets the modals this request flashed.
             */
            public function close(): void
            {
                $component = $this->tallkit->livewireComponent();

                if (! $component) {
                    $this->tallkit->forgetFlashedModal();

                    return;
                }

                $component->dispatch($this->tallkit->eventName('modal-close'));
            }
        };
    }

    protected function modalSessionKey(): string
    {
        return $this->storageKey('modals');
    }

    /**
     * Internal: keeps $name in the session's flash so tk:modal opens it on the next page, with the others flashed in
     * this request. Nothing without a started session.
     */
    public function flashModal(string $name): void
    {
        if (! $this->isSessionStarted()) {
            return;
        }

        $key = $this->modalSessionKey();
        $previous = in_array($key, (array) Session::get('_flash.new', []), true) ? (array) Session::get($key, []) : [];

        Session::flash($key, array_values(array_unique([...$previous, $name])));
    }

    /**
     * Internal: drops $name (every name when null) from the modals this request flashed; a flash from the previous
     * request is kept.
     */
    public function forgetFlashedModal(?string $name = null): void
    {
        $key = $this->modalSessionKey();

        // Only this request's show(): a modal flashed by the previous request opens on the page this request renders.
        if (! $this->isSessionStarted() || ! in_array($key, (array) Session::get('_flash.new', []), true)) {
            return;
        }

        Session::put($key, $name === null ? [] : array_values(array_diff((array) Session::get($key, []), [$name])));
    }

    /**
     * Internal: whether tk:modal $name opens on load because it was flashed; it is removed from the session once read,
     * and every copy of it in this request opens too. False for null or without a started session.
     */
    public function isModalFlashed(?string $name): bool
    {
        if ($name === null || ! $this->isSessionStarted()) {
            return false;
        }

        // Per request object, not a scoped binding: a test sends several requests to one app without flushing it.
        $shown = (array) request()->attributes->get($this->storageKey('shown-modals'), []);

        if (isset($shown[$name])) {
            return true;
        }

        $key = $this->modalSessionKey();
        $names = (array) Session::get($key, []);

        if (! in_array($name, $names, true)) {
            return false;
        }

        // Removed once shown, or this request's flash opens it again on the next page; $shown opens every copy here.
        Session::put($key, array_values(array_diff($names, [$name])));
        request()->attributes->set($this->storageKey('shown-modals'), [...$shown, $name => true]);

        return true;
    }
}
