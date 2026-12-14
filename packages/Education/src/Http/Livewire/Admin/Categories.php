<?php

namespace Packages\Education\Http\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Models\Category;
use Packages\Education\Services\EducationContentService;

class Categories extends Component
{
    use GuardsEducationAdmin;
    use WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public $image;

    public function openCreate(): void
    {
        $this->cancel();
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'slug', 'description', 'image']);
        $this->is_active = true;
        $this->sort_order = 0;
        $this->showForm = false;
    }

    public function edit(int $id): void
    {
        $category = Category::query()->findOrFail($id);
        $this->showForm = true;
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->description = (string) $category->description;
        $this->is_active = (bool) $category->is_active;
        $this->sort_order = (int) $category->sort_order;
    }

    public function save(EducationContentService $content): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:180',
            'slug' => 'nullable|string|max:180',
            'description' => 'nullable|string|max:2000',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0|max:9999',
            'image' => 'nullable|image|max:4096',
        ]);
        $content->saveCategory($data, $this->editingId ? Category::query()->findOrFail($this->editingId) : null);
        $this->cancel();
        session()->flash('education_notice', 'دسته‌بندی ذخیره شد.');
    }

    public function delete(int $id, EducationContentService $content): void
    {
        $content->deleteCategory(Category::query()->findOrFail($id));
        session()->flash('education_notice', 'دسته‌بندی حذف شد. دوره‌های قبلی باقی می‌مانند.');
    }

    public function render()
    {
        return view('education::admin.categories', [
            'categories' => Category::query()->orderBy('sort_order')->orderBy('id')->paginate(20),
        ])->layout('admin.layouts.master');
    }
}
