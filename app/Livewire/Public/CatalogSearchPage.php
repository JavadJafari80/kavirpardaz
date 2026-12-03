<?php

namespace App\Livewire\Public;

use Packages\Catalog\Services\UnifiedCatalogSearch;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('جستجوی محصولات')]
class CatalogSearchPage extends Component
{
    #[Url(as: 'q', except: '')]
    public string $q = '';

    public function render(UnifiedCatalogSearch $search)
    {
        $term = $search->normalizeTerm($this->q);
        $found = mb_strlen($term) >= 2
            ? $search->search($term, 24)
            : ['items' => [], 'total' => 0];

        return view('livewire.public.catalog-search-page', [
            'term' => $term,
            'items' => $found['items'],
            'total' => $found['total'],
        ]);
    }
}
