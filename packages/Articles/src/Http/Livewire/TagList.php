<?php

namespace Packages\Articles\Http\Livewire;

use App\Helpers\GeneralHelper;
use Packages\Articles\Models\ArticleTag;
use Packages\Articles\Services\ArticleService;
use Livewire\Component;
use Livewire\WithPagination;

class TagList extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    protected $queryString = ['search'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->resetValidation();
        $this->editingId = $id;

        if ($id) {
            $tag = ArticleTag::findOrFail($id);
            $this->name = $tag->name;
            $this->slug = $tag->slug;
        } else {
            $this->reset(['name', 'slug']);
        }

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
    }

    public function updatedName(string $value): void
    {
        if ($this->editingId === null || $this->slug === '') {
            $this->slug = GeneralHelper::slugify($value);
        }
    }

    public function save(ArticleService $service): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
        ]);

        $tag = $this->editingId ? ArticleTag::findOrFail($this->editingId) : null;
        $service->saveTag($tag, [
            'name' => $this->name,
            'slug' => $this->slug,
        ]);

        session()->flash('success', 'برچسب ذخیره شد.');
        $this->closeForm();
    }

    public function delete(int $id, ArticleService $service): void
    {
        $service->deleteTag(ArticleTag::findOrFail($id));
        session()->flash('success', 'برچسب حذف شد.');
    }

    public function render()
    {
        $tags = ArticleTag::query()
            ->withCount('articles')
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.articles.tag-list', compact('tags'))
            ->layout('admin.layouts.master');
    }
}
