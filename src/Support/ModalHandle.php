<?php

namespace TALLKit\Support;

use TALLKit\TALLKit;

class ModalHandle
{
    public function __construct(
        protected TALLKit $tallkit,
        protected string $name,
        protected bool $scope = false,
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

    public function open(): void
    {
        $this->show();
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
}
