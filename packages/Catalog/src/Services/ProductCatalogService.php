<?php

namespace Packages\Catalog\Services;

use Packages\Catalog\Models\PackageItem;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductAttributeValue;
use Packages\Catalog\Models\ProductCategory;
use Packages\Catalog\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductCatalogService
{
    public function createCategory(array $data): ProductCategory
    {
        return DB::transaction(function () use ($data) {
            $data['slug'] = $data['slug'] ?? \App\Helpers\GeneralHelper::slugify($data['name']);
            $data['is_active'] = (bool) ($data['is_active'] ?? true);
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

            return ProductCategory::create($data);
        });
    }

    public function updateCategory(ProductCategory $category, array $data): ProductCategory
    {
        return DB::transaction(function () use ($category, $data) {
            if (! empty($data['slug']) && $data['slug'] !== $category->slug) {
                $data['slug'] = $this->uniqueCategorySlug($data['slug'], $category->id);
            } elseif (empty($data['slug'])) {
                $data['slug'] = \App\Helpers\GeneralHelper::slugify($data['name'] ?? $category->name);
            }

            $category->update(array_filter($data, fn ($k) => in_array($k, ['parent_id', 'name', 'menu_title', 'slug', 'description', 'icon', 'is_active', 'sort_order', 'meta_title', 'meta_description'], true), 2));

            return $category->fresh();
        });
    }

    public function deleteCategory(ProductCategory $category): void
    {
        $hasChildren = $category->children()->exists();
        $hasProducts = $category->products()->exists();

        if ($hasChildren || $hasProducts) {
            throw ValidationException::withMessages([
                'category' => 'این دسته‌بندی ح فرزند یا محصول دارد و قابل حذف نیست.',
            ]);
        }

        $category->delete();
    }

    public function toggleCategory(ProductCategory $category): ProductCategory
    {
        $category->update(['is_active' => ! $category->is_active]);

        return $category->fresh();
    }

    public function createProduct(array $data, array $attributeValues = [], array $images = []): Product
    {
        return DB::transaction(function () use ($data, $attributeValues, $images) {
            $data['slug'] = $data['slug'] ?? \App\Helpers\GeneralHelper::slugify($data['name']);
            if (Product::where('slug', $data['slug'])->exists()) {
                throw ValidationException::withMessages([
                    'slug' => 'این نامک قبلاً ثبت شده است.',
                ]);
            }
            $data['base_price'] = (float) ($data['base_price'] ?? 0);
            $data['type'] = $data['type'] ?? Product::TYPE_MAIN;
            $data['is_active'] = (bool) ($data['is_active'] ?? true);
            $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
            $data['specifications'] = $data['specifications'] ?? [];

            $product = Product::create($data);

            $this->syncAttributeValues($product, $attributeValues);
            $this->syncImages($product, $images);

            return $product->fresh(['images', 'attributeValues.attribute']);
        });
    }

    public function updateProduct(Product $product, array $data, array $attributeValues = [], array $images = []): Product
    {
        return DB::transaction(function () use ($product, $data, $attributeValues, $images) {
            if (! empty($data['slug']) && $data['slug'] !== $product->slug) {
                $data['slug'] = $this->uniqueProductSlug($data['slug'], $product->id);
            } elseif (empty($data['slug'])) {
                $data['slug'] = \App\Helpers\GeneralHelper::slugify($data['name'] ?? $product->name);
            }

            $data['base_price'] = isset($data['base_price']) ? (float) $data['base_price'] : $product->base_price;
            $data['is_active'] = isset($data['is_active']) ? (bool) $data['is_active'] : $product->is_active;
            if (isset($data['is_featured'])) {
                $data['is_featured'] = (bool) $data['is_featured'];
            }
            if (isset($data['sort_order'])) {
                $data['sort_order'] = (int) $data['sort_order'];
            }

            $updatable = array_filter($data, fn ($k) => in_array($k, [
                'category_id', 'type', 'sku', 'name', 'name_en', 'menu_title', 'show_in_menu', 'slug',
                'short_description', 'description', 'specifications', 'base_price', 'price_type',
                'tax_rate_id', 'calculator_type', 'education_subject_type', 'education_subject_id',
                'is_active', 'publish_status', 'is_featured', 'sort_order',
                'meta_title', 'meta_description', 'cta_label', 'contact_phone', 'hero_image',
            ], true), 2);

            $product->update($updatable);
            $this->syncAttributeValues($product, $attributeValues);
            $this->syncImages($product, $images);

            return $product->fresh(['images', 'attributeValues.attribute']);
        });
    }

    public function toggleProduct(Product $product): Product
    {
        $product->update(['is_active' => ! $product->is_active]);

        return $product->fresh();
    }

    public function deleteProduct(Product $product): void
    {
        if ($product->pricingPlans()->exists()) {
            throw ValidationException::withMessages([
                'product' => 'این محصول طرح قیمت فعال دارد و قابل حذف نیست. ابتدا طرح‌ها را حذف کنید.',
            ]);
        }

        DB::transaction(function () use ($product) {
            $product->leads()->update(['product_id' => null]);

            foreach ($product->images as $image) {
                if (Storage::disk('public')->exists($image->path)) {
                    Storage::disk('public')->delete($image->path);
                }
            }

            if ($product->hero_image && Storage::disk('public')->exists($product->hero_image)) {
                Storage::disk('public')->delete($product->hero_image);
            }

            $product->delete();
        });
    }

    public function reorderProducts(array $orderedIds): void
    {
        foreach ($orderedIds as $sortOrder => $productId) {
            Product::where('id', $productId)->update(['sort_order' => (int) $sortOrder]);
        }
    }

    public function syncPackages(Product $product, array $selections): void
    {
        $current = PackageItem::where('product_id', $product->id)->pluck('quantity', 'package_id')->toArray();

        foreach ($selections as $packageId => $quantity) {
            PackageItem::updateOrCreate(
                ['package_id' => (int) $packageId, 'product_id' => $product->id],
                ['quantity' => max(1, (int) $quantity)]
            );
        }

        $toRemove = array_diff(array_keys($current), array_keys($selections));

        if (! empty($toRemove)) {
            PackageItem::where('product_id', $product->id)->whereIn('package_id', $toRemove)->delete();
        }
    }

    public function uploadProductImage(Product $product, \Illuminate\Http\UploadedFile $file, bool $primary = false): ProductImage
    {
        if ($primary) {
            $product->images()->update(['is_primary' => false]);
        }

        $path = $file->store('products/images', 'public');

        return ProductImage::create([
            'product_id' => $product->id,
            'path' => $path,
            'alt' => $file->getClientOriginalName(),
            'is_primary' => $primary,
            'sort_order' => (int) ($product->images()->max('sort_order') ?? 0) + 1,
        ]);
    }

    public function deleteProductImage(ProductImage $image): void
    {
        if (Storage::disk('public')->exists($image->path)) {
            Storage::disk('public')->delete($image->path);
        }

        $image->delete();
    }

    private function syncAttributeValues(Product $product, array $values): void
    {
        if (empty($values)) {
            return;
        }

        $existing = ProductAttributeValue::where('product_id', $product->id)->pluck('attribute_id')->toArray();

        foreach ($values as $attributeId => $value) {
            if ($value === '' || $value === null) {
                continue;
            }

            if (in_array((int) $attributeId, $existing, true)) {
                ProductAttributeValue::where('product_id', $product->id)
                    ->where('attribute_id', $attributeId)
                    ->update(['value' => (string) $value]);
            } else {
                ProductAttributeValue::create([
                    'product_id' => $product->id,
                    'attribute_id' => (int) $attributeId,
                    'value' => (string) $value,
                ]);
            }
        }
    }

    private function syncImages(Product $product, array $images): void
    {
        $oldImages = $product->images;
        $newPaths = array_column($images, 'path');

        foreach ($oldImages as $old) {
            if (! in_array($old->path, $newPaths, true) && Storage::disk('public')->exists($old->path)) {
                Storage::disk('public')->delete($old->path);
            }
        }

        if (empty($images)) {
            $product->images()->delete();

            return;
        }

        $sort = 0;
        $primarySeen = false;

        foreach ($images as $index => $image) {
            $isPrimary = isset($image['is_primary']) && (bool) $image['is_primary'] && ! $primarySeen;

            if ($isPrimary) {
                $primarySeen = true;
            }

            ProductImage::create([
                'product_id' => $product->id,
                'path' => $image['path'],
                'alt' => $image['alt'] ?? null,
                'is_primary' => $isPrimary,
                'sort_order' => $sort++,
            ]);
        }
    }

    private function uniqueCategorySlug(string $slug, ?int $excludeId = null): string
    {
        $base = $slug;
        $counter = 1;

        while (true) {
            $query = ProductCategory::where('slug', $slug);
            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }

            if (! $query->exists()) {
                return $slug;
            }

            $slug = $base.'-'.$counter++;
        }
    }

    private function uniqueProductSlug(string $slug, ?int $excludeId = null): string
    {
        $base = $slug;
        $counter = 1;

        while (true) {
            $query = Product::where('slug', $slug);
            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }

            if (! $query->exists()) {
                return $slug;
            }

            $slug = $base.'-'.$counter++;
        }
    }
}
