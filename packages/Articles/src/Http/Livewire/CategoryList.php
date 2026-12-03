<?php

namespace Packages\Articles\Http\Livewire;

use App\Helpers\GeneralHelper;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Services\ArticleService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class CategoryList extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $sortOrder = '0';

    public $image = null;

    public bool $removeImage = false;

    public ?string $currentImage = null;

    protected $queryString = ['search'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->resetValidation();
        $this->editingId = $id;
        $this->image = null;
        $this->removeImage = false;

        if ($id) {
            $category = ArticleCategory::findOrFail($id);
            $this->name = $category->name;
            $this->slug = $category->slug;
            $this->description = (string) $category->description;
            $this->sortOrder = (string) $category->sort_order;
            $this->currentImage = $category->image_path;
        } else {
            $this->reset(['name', 'slug', 'description', 'currentImage']);
            $this->sortOrder = '0';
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
            'description' => 'nullable|string|max:2000',
            'sortOrder' => 'nullable|integer|min:0|max:9999',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
        ]);

        $category = $this->editingId ? ArticleCategory::findOrFail($this->editingId) : null;
        $service->saveCategory($category, [
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'sort_order' => (int) $this->sortOrder,
        ], $this->image ?: null, $this->removeImage);

        session()->flash('success', 'دسته‌بندی ذخیره شد.');
        $this->closeForm();
    }

    public function delete(int $id, ArticleService $service): void
    {
        $service->deleteCategory(ArticleCategory::findOrFail($id));
        session()->flash('success', 'دسته‌بندی حذف شد.');
    }

    public function clearImage(): void
    {
        $this->image = null;
        $this->removeImage = true;
        $this->currentImage = null;
    }

    public function render()
    {
        $categories = ArticleCategory::query()
            ->withCount('articles')
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.articles.category-list', compact('categories'))
            ->layout('admin.layouts.master');
    }
}
