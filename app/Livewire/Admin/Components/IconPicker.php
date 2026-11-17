<?php

namespace App\Livewire\Admin\Components;

use Livewire\Attributes\On;
use Livewire\Component;

class IconPicker extends Component
{
    public string $selectedIcon = '';

    public string $search = '';

    public array $icons = [];

    public array $filteredIcons = [];

    public bool $showModal = false;

    public string $targetInput = '';

    public int $iconPage = 1;

    public int $iconsPerPage = 120;

    public function mount(string $selectedIcon = '', string $targetInput = ''): void
    {
        $this->icons = config('fontawesome-solid-icons', []);
        $this->filteredIcons = $this->icons;
        $this->selectedIcon = $selectedIcon;
        $this->targetInput = $targetInput;
    }

    public function updatedSearch(): void
    {
        $this->iconPage = 1;
        $this->filterIcons();
    }

    protected function filterIcons(): void
    {
        if ($this->search === '') {
            $this->filteredIcons = $this->icons;

            return;
        }

        $term = mb_strtolower($this->search);

        $this->filteredIcons = array_values(array_filter($this->icons, function ($icon) use ($term) {
            return str_contains(mb_strtolower($icon), $term);
        }));
    }

    #[On('openIconPicker')]
    public function openPicker($targetInput = ''): void
    {
        if (is_array($targetInput)) {
            $targetInput = $targetInput['targetInput'] ?? '';
        }

        if ($targetInput) {
            $this->targetInput = $targetInput;
        }

        $this->search = '';
        $this->iconPage = 1;
        $this->filterIcons();
        $this->showModal = true;
    }

    public function selectIcon(string $icon): void
    {
        $this->selectedIcon = $icon;
        $this->showModal = false;

        $this->dispatch('iconSelected', [
            'icon' => $icon,
            'target' => $this->targetInput,
        ]);
    }

    public function clearSelection(): void
    {
        $this->selectedIcon = '';
        $this->dispatch('iconSelected', [
            'icon' => '',
            'target' => $this->targetInput,
        ]);
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->search = '';
        $this->iconPage = 1;
        $this->filterIcons();
    }

    public function previousPage(): void
    {
        if ($this->iconPage > 1) {
            $this->iconPage--;
        }
    }

    public function nextPage(): void
    {
        if ($this->iconPage < $this->totalIconPages) {
            $this->iconPage++;
        }
    }

    public function getTotalIconPagesProperty(): int
    {
        return max(1, (int) ceil(count($this->filteredIcons) / $this->iconsPerPage));
    }

    public function getPaginatedIconsProperty(): array
    {
        $offset = ($this->iconPage - 1) * $this->iconsPerPage;

        return array_slice($this->filteredIcons, $offset, $this->iconsPerPage);
    }

    public function render()
    {
        return view('livewire.admin.components.icon-picker', [
            'paginatedIcons' => $this->paginatedIcons,
            'totalIconPages' => $this->totalIconPages,
            'totalIcons' => count($this->filteredIcons),
        ]);
    }
}
