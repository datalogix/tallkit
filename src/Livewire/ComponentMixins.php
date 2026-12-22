<?php

namespace TALLKit\Livewire;

use Livewire\Component;
use TALLKit\Livewire\Mixins\AlertMixin;
use TALLKit\Livewire\Mixins\ModalMixin;
use TALLKit\Livewire\Mixins\NotificationMixin;
use TALLKit\Livewire\Mixins\ToastMixin;
use TALLKit\Livewire\Mixins\UploadMixin;

class ComponentMixins
{
    // Macros: Livewire only calls real public methods; NotificationActions lets the notification ones through.
    protected const MIXINS = [
        AlertMixin::class,
        ModalMixin::class,
        NotificationMixin::class,
        ToastMixin::class,
        UploadMixin::class,
    ];

    /**
     * Internal: adds the toast, alert, modal, notification and upload macros to every Livewire component.
     */
    public static function register()
    {
        foreach (static::MIXINS as $mixin) {
            Component::mixin(new $mixin);
        }
    }
}
