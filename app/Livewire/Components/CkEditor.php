<?php

namespace App\Livewire\Components;

use Livewire\Component;

class CkEditor extends Component
{
    public string $model = 'description';

    public ?string $value = null;

    public ?string $uploadUrl = null;

    public function mount($model, $value = null, $uploadUrl = null)
    {
        $this->model = $model;
        $this->value = $value;
        $this->uploadUrl = $uploadUrl;
    }

    public function render()
    {
        return view('livewire.components.ck-editor');
    }
}
