<?php

namespace TALLKit\Livewire\Mixins;

use TALLKit\Facades\TALLKit;

class ToastMixin
{
    /**
     * $this->toast(...): TALLKit::toast() from a Livewire component, sent with this response.
     */
    public function toast()
    {
        return fn (...$args) => TALLKit::toast(...$args);
    }
}
