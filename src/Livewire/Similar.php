<?php

namespace TALLKit\Livewire;

use Attribute;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attribute as LivewireAttribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class Similar extends LivewireAttribute
{
    /**
     * #[Similar('record')] on the property checked for similar records; $record names the component's property (a dot
     * path) holding the model being edited, left out of the matches.
     */
    public function __construct(public ?string $record = null) {}

    /**
     * Internal: the model the attribute's $record names, or null when it isn't a model.
     */
    public function getRecord(): ?Model
    {
        $record = $this->record ? data_get($this->component, $this->record) : null;

        return $record instanceof Model ? $record : null;
    }

    /**
     * Internal: Livewire's hook when the property changes: closes the similar box and clears the field's error, so the
     * list never refers to an old value.
     */
    public function update(): void
    {
        $this->component->reset('similar');
        $this->component->resetValidation($this->getName());
    }
}
