<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Facades\Session;
use TALLKit\TALLKit;

trait InteractsWithModal
{
    public function modal(string $name, bool $scope = false): object
    {
        return new class($this, $name, $scope)
        {
            public function __construct(
                protected TALLKit $tallkit,
                protected string $name,
                protected bool $scope
            ) {}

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

    public function modals(): object
    {
        return new class($this)
        {
            public function __construct(
                protected TALLKit $tallkit,
            ) {}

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

    public function flashModal(string $name): void
    {
        if (! $this->isSessionStarted()) {
            return;
        }

        $key = $this->modalSessionKey();
        $previous = in_array($key, (array) Session::get('_flash.new', []), true) ? (array) Session::get($key, []) : [];

        Session::flash($key, array_values(array_unique([...$previous, $name])));
    }

    public function forgetFlashedModal(?string $name = null): void
    {
        $key = $this->modalSessionKey();

        // Only this request's show(): a modal flashed by the previous request opens on the page this request renders.
        if (! $this->isSessionStarted() || ! in_array($key, (array) Session::get('_flash.new', []), true)) {
            return;
        }

        Session::put($key, $name === null ? [] : array_values(array_diff((array) Session::get($key, []), [$name])));
    }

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
