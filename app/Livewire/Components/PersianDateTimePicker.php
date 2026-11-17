<?php

namespace App\Livewire\Components;

use Livewire\Attributes\On;
use Livewire\Component;

class PersianDateTimePicker extends Component
{
    public string $field;

    public ?int $value = null;

    public string $label = '';

    public string $placeholder = 'انتخاب کنید';

    #[On('date-selected')]
    public function setDate(string $field, int $value): void
    {
        if ($field === $this->field) {
            $this->value = $value;

            $this->dispatch('date-updated', field: $field, value: $value);
        }
    }

    public function render()
    {
        return view('livewire.components.persian-date-time-picker');
    }
}
