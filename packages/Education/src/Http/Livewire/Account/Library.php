<?php

namespace Packages\Education\Http\Livewire\Account;

use Livewire\Component;
use Packages\Education\Services\EducationLibraryService;

class Library extends Component
{
    public string $tab = 'home';

    public function mount(): void
    {
        $this->tab = match (request()->route()?->getName()) {
            'education.account.courses' => 'courses',
            'education.account.videos' => 'videos',
            'education.account.progress' => 'progress',
            default => 'home',
        };
    }

    public function render(EducationLibraryService $library)
    {
        return view('education::account.library', [
            'payload' => $library->payload(auth()->user()),
        ])->layout('layouts.account');
    }
}
