<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Nfc\Models\NfcCardTemplate;

class TemplateList extends Component
{
    public function toggle(int $id): void
    {
        $template = NfcCardTemplate::query()->findOrFail($id);
        $template->update(['is_active' => ! $template->is_active]);
    }

    public function render()
    {
        return view('livewire.admin.nfc.template-list', [
            'templates' => NfcCardTemplate::query()->orderBy('sort_order')->get(),
        ])->layout('admin.layouts.master');
    }
}
