<?php

namespace TALLKit\Livewire\Mixins;

use TALLKit\Facades\TALLKit;

class UploadMixin
{
    /**
     * $this->uploadPrune($original, $current, $disk): TALLKit::uploadPrune(): deletes the stored files $original had
     * and $current no longer has, and returns their paths.
     */
    public function uploadPrune()
    {
        return fn ($original, $current, ?string $disk = null) => TALLKit::uploadPrune($original, $current, $disk);
    }

    /**
     * $this->uploadKept($original, $current, $disk): TALLKit::uploadKept(): the values of $current to save, new files
     * and the paths $original already stored (a path the browser invented is dropped).
     */
    public function uploadKept()
    {
        return fn ($original, $current, ?string $disk = null) => TALLKit::uploadKept($original, $current, $disk);
    }
}
