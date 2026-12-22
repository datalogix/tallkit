<?php

namespace TALLKit\Livewire\Mixins;

use TALLKit\Facades\TALLKit;

class ModalMixin
{
    /**
     * $this->modal($name): TALLKit::modal() scoped to this component, so only the modals it renders answer.
     */
    public function modal()
    {
        return fn ($name) => TALLKit::modal($name, scope: true);
    }

    /**
     * $this->modals(): TALLKit::modals(), for $this->modals()->close() on every modal of the page.
     */
    public function modals()
    {
        return fn () => TALLKit::modals();
    }
}
