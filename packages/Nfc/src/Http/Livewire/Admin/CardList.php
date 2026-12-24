<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Services\NfcCardService;

class CardList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public function toggle(int $id, NfcCardService $cards): void
    {
        $card = NfcCard::query()->findOrFail($id);
        $cards->setActive($card, ! $card->is_active, Auth::user());
    }

    public function render()
    {
        $cards = NfcCard::query()
            ->with('design')
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('admin_title', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term);
                });
            })
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.nfc.card-list', ['cards' => $cards])
            ->layout('admin.layouts.master');
    }
}
