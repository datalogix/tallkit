<?php

namespace TALLKit\Support;

use TALLKit\TALLKit;

class ModalsHandle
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
}
