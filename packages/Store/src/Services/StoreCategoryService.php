<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreCategory;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreCategoryService
{
    public function __construct(private StoreAccessService $access) {}

    public function save(?StoreCategory $category, array $data, $user): StoreCategory
    {
        $this->access->assertCanAccess($user, 'admin/store/categories');

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'نام دسته‌بندی الزامی است.']);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            $slug = 'cat-'.Str::random(6);
        }

        $parentId = $data['parent_id'] ?? null;
        if ($parentId) {
            $parentId = (int) $parentId;
            if ($category && $this->wouldCreateCycle($category->id, $parentId)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'انتخاب این والد باعث ایجاد چرخه در درخت دسته‌بندی می‌شود.',
                ]);
            }
        } else {
            $parentId = null;
        }

        $exists = StoreCategory::withTrashed()
            ->where('slug', $slug)
            ->when($category, fn ($q) => $q->where('id', '!=', $category->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'این نامک قبلاً ثبت شده است.']);
        }

        return DB::transaction(function () use ($category, $data, $name, $slug, $parentId, $user) {
            $payload = [
                'parent_id' => $parentId,
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
            ];

            if (array_key_exists('image_path', $data)) {
                $payload['image_path'] = $data['image_path'];
            }

            if ($category) {
                $category->update($payload);
            } else {
                $category = StoreCategory::create($payload);
            }

            ActivityLogger::log('store_category_saved', 'دسته‌بندی ذخیره شد: '.$category->name, 'store', $category);

            return $category->fresh();
        });
    }

    public function delete(StoreCategory $category, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/categories');

        if ($category->children()->exists()) {
            throw ValidationException::withMessages(['category' => 'این دسته زیر‌مجموعه دارد.']);
        }

        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['category' => 'این دسته محصول دارد و قابل حذف نیست.']);
        }

        $category->delete();
        ActivityLogger::log('store_category_deleted', 'دسته‌بندی حذف شد: '.$category->name, 'store', $category);
    }

    public function wouldCreateCycle(int $categoryId, int $parentId): bool
    {
        if ($categoryId === $parentId) {
            return true;
        }

        $current = StoreCategory::find($parentId);
        while ($current) {
            if ((int) $current->id === $categoryId) {
                return true;
            }
            $current = $current->parent;
        }

        return false;
    }

    public function tree(bool $onlyActive = false): array
    {
        $query = StoreCategory::query()->orderBy('sort_order')->orderBy('name');
        if ($onlyActive) {
            $query->where('is_active', true);
        }

        $flat = $query->get()->toArray();
        $byId = [];
        $roots = [];

        foreach ($flat as $row) {
            $row['children'] = [];
            $byId[$row['id']] = $row;
        }

        foreach ($flat as $row) {
            if ($row['parent_id'] && isset($byId[$row['parent_id']])) {
                $byId[$row['parent_id']]['children'][] = &$byId[$row['id']];
            } else {
                $roots[] = &$byId[$row['id']];
            }
        }

        return $roots;
    }
}
