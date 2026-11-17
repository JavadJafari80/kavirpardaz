<?php

namespace App\PowerGridThemes;

use PowerComponents\LivewirePowerGrid\Themes\Tailwind;

class DefaultTheme extends Tailwind
{
    public string $name = 'tailwind';

    public function table(): array
    {
        return [
            'layout' => [
                'base' => 'min-w-full w-full',
                'div' => 'relative bg-white border border-[#E6EBE7] shadow-sm rounded-xl overflow-hidden',
                'table' => 'min-w-full divide-y divide-gray-200',
                'container' => 'overflow-x-auto',
                'actions' => 'flex gap-2',
            ],

            'header' => [
                'thead' => 'bg-[#FAFBF9]',
                'tr' => '',
                'th' => 'px-4 py-3 text-right text-xs font-semibold text-[#758078]',
                'thAction' => 'px-4 py-3 font-semibold',
            ],

            'body' => [
                'tbody' => 'bg-white divide-y divide-[#EFF2EF]',
                'tbodyEmpty' => '',
                'tr' => 'hover:bg-[#F7F8F5] transition',
                'td' => 'px-4 py-2.5 whitespace-nowrap text-sm text-[#202923]',
                'tdEmpty' => 'px-4 py-6 text-center text-[#758078]',
                'tdSummarize' => 'px-4 py-2 text-sm text-gray-600 text-right space-y-2',
                'trSummarize' => '',
                'tdFilters' => '',
                'trFilters' => '',
                'tdActionsContainer' => 'flex gap-2',
            ],
        ];
    }

    public function footer(): array
    {
        return [
            'view' => $this->root().'.footer',
            'select' => 'border border-[#E6EBE7] rounded-lg px-3 py-1.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
        ];
    }

    public function cols(): array
    {
        return [
            'div' => 'select-none flex items-center gap-1',
        ];
    }

    public function editable(): array
    {
        return [
            'view' => $this->root().'.editable',
            'input' => 'w-full px-2 py-1 text-sm border border-[#E6EBE7] rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
        ];
    }

    public function toggleable(): array
    {
        return [
            'view' => $this->root().'.toggleable',
        ];
    }

    public function checkbox(): array
    {
        return [
            'th' => 'px-4 py-3 text-left text-xs font-semibold text-gray-500',
            'base' => '',
            'label' => 'flex items-center gap-2',
            'input' => 'rounded border-gray-300 text-[#1D5948] focus:ring-indigo-500',
        ];
    }

    public function radio(): array
    {
        return [
            'th' => 'px-4 py-3 text-left text-xs font-semibold text-gray-500',
            'base' => '',
            'label' => 'flex items-center gap-2',
            'input' => 'rounded-full border-gray-300 text-[#1D5948] focus:ring-indigo-500',
        ];
    }

    public function filterBoolean(): array
    {
        return [
            'view' => $this->root().'.filters.boolean',
            'base' => 'min-w-[5rem]',
            'select' => 'w-full px-2 py-1 text-sm border border-[#E6EBE7] rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
        ];
    }

    public function filterDatePicker(): array
    {
        return [
            'base' => '',
            'view' => $this->root().'.filters.date-picker',
            'input' => 'w-full px-2 py-1 text-sm border border-[#E6EBE7] rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
        ];
    }

    public function filterMultiSelect(): array
    {
        return [
            'view' => $this->root().'.filters.multi-select',
            'base' => 'w-full',
            'select' => 'w-full mt-1 text-sm',
        ];
    }

    public function filterNumber(): array
    {
        return [
            'view' => $this->root().'.filters.number',
            'input' => 'w-full px-2 py-1 text-sm border border-[#E6EBE7] rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
        ];
    }

    public function filterSelect(): array
    {
        return [
            'view' => $this->root().'.filters.select',
            'base' => '',
            'select' => 'w-full px-2 py-1 text-sm border border-[#E6EBE7] rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
        ];
    }

    public function filterInputText(): array
    {
        return [
            'view' => $this->root().'.filters.input-text',
            'base' => 'min-w-[9.5rem]',
            'select' => 'w-full px-2 py-1 text-sm border border-[#E6EBE7] rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
            'input' => 'w-full px-2 py-1 text-sm border border-[#E6EBE7] rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
        ];
    }

    public function searchBox(): array
    {
        return [
            'input' => 'w-full sm:w-64 px-3 py-2 text-sm border border-[#E6EBE7] rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-[#1D5948]/30 focus:border-[#1D5948]',
            'iconClose' => 'text-[#9AA69D]',
            'iconSearch' => 'text-[#9AA69D] mr-2 w-5 h-5',
        ];
    }
}
