<?php

namespace App\Livewire\Public;

use Packages\Catalog\Services\UnifiedCatalogSearch;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Throwable;

class HeaderSearch extends Component
{
    public string $q = '';

    public bool $open = false;

    public bool $loading = false;

    public ?string $error = null;

    public int $totalCount = 0;

    /** @var array<int, array{type:string,label:string,url:string,meta:?string,image:?string,price:?string,stock:?string}> */
    public array $results = [];

    private const LIMIT = 6;

    public function updatedQ(): void
    {
        $this->search();
    }

    public function search(): void
    {
        $this->error = null;
        $term = app(UnifiedCatalogSearch::class)->normalizeTerm($this->q);

        if (mb_strlen($term) < 2) {
            $this->results = [];
            $this->totalCount = 0;
            $this->open = false;
            $this->loading = false;

            return;
        }

        $this->loading = true;

        try {
            $found = app(UnifiedCatalogSearch::class)->search($term, self::LIMIT);
            $this->results = $found['items'];
            $this->totalCount = $found['total'];
            $this->open = true;
        } catch (Throwable $e) {
            Log::warning('header search failed', ['error' => $e->getMessage()]);
            $this->results = [];
            $this->totalCount = 0;
            $this->open = true;
            $this->error = 'خطا در جستجو. لطفاً دوباره تلاش کنید.';
        } finally {
            $this->loading = false;
        }
    }

    /**
     * Enter / submit → unified results page (never silent redirect to hardware shop).
     */
    public function goToAllResults()
    {
        $term = app(UnifiedCatalogSearch::class)->normalizeTerm($this->q);
        if (mb_strlen($term) < 2) {
            return null;
        }

        $this->dispatch('header-search-close');

        return redirect()->route('catalog.search', ['q' => $term]);
    }

    public function selectResult(int $index)
    {
        $url = $this->results[$index]['url'] ?? null;
        if (! is_string($url) || $url === '') {
            return null;
        }

        $this->dispatch('header-search-close');

        return redirect()->to($url);
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function clearAndClose(): void
    {
        $this->q = '';
        $this->results = [];
        $this->totalCount = 0;
        $this->open = false;
        $this->error = null;
        $this->loading = false;
        $this->dispatch('header-search-close');
    }

    public function render()
    {
        return view('livewire.public.header-search');
    }
}
