<?php

namespace TALLKit\Livewire\Mixins;

use TALLKit\Facades\TALLKit;

class AlertMixin
{
    /**
     * $this->alert(...): TALLKit::alert() from a Livewire component.
     */
    public function alert()
    {
        return fn (...$args) => TALLKit::alert(...$args);
    }
}
