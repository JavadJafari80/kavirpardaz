<?php

namespace Packages\Articles\Http\Livewire;

use Packages\Articles\Models\Article;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Services\ArticleService;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $categoryId = '';

    public string $sort = 'created_at';

    public string $dir = 'desc';

    /** @var list<int> */
    public array $selected = [];

    public bool $selectAll = false;

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
        'categoryId' => ['except' => ''],
        'sort' => ['except' => 'created_at'],
        'dir' => ['except' => 'desc'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryId(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, ['created_at', 'published_at', 'views_count', 'title'], true)) {
            return;
        }

        if ($this->sort === $column) {
            $this->dir = $this->dir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->dir = 'desc';
        }

        $this->resetPage();
    }

    public function updatedSelectAll(bool $value): void
    {
        if (! $value) {
            $this->selected = [];

            return;
        }

        $this->selected = $this->query()->paginate(15)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function delete(int $id, ArticleService $service): void
    {
        $service->delete(Article::findOrFail($id));
        $this->selected = array_values(array_filter($this->selected, fn ($sid) => (int) $sid !== $id));
        session()->flash('success', 'مقاله حذف شد.');
    }

    public function deleteSelected(ArticleService $service): void
    {
        if ($this->selected === []) {
            return;
        }

        $count = $service->deleteMany($this->selected);
        $this->selected = [];
        $this->selectAll = false;
        session()->flash('success', $count.' مقاله حذف شد.');
    }

    public function render()
    {
        $articles = $this->query()->paginate(15);
        $categories = ArticleCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('livewire.admin.articles.article-list', [
            'articles' => $articles,
            'categories' => $categories,
        ])->layout('admin.layouts.master');
    }

    private function query()
    {
        $sort = in_array($this->sort, ['created_at', 'published_at', 'views_count', 'title'], true)
            ? $this->sort
            : 'created_at';
        $dir = $this->dir === 'asc' ? 'asc' : 'desc';

        return Article::query()
            ->with(['category:id,name', 'author:id,name,last_name'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('excerpt', 'like', $term);
                });
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->categoryId !== '', fn ($q) => $q->where('category_id', (int) $this->categoryId))
            ->orderBy($sort, $dir)
            ->orderByDesc('id');
    }
}
