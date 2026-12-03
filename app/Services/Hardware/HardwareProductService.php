<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwProduct;
use App\Models\Hardware\HwProductAttributeValue;
use App\Models\Hardware\HwProductImage;
use App\Models\Hardware\HwProductVariation;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HardwareProductService
{
    public function __construct(
        private HardwareAccessService $access,
        private HardwarePricingService $pricing,
        private HardwareInventoryService $inventory,
    ) {}

    public function save(?HwProduct $product, array $data, $user): HwProduct
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw ValidationException::withMessages(['name' => 'عنوان محصول الزامی است.']);
        }

        $this->pricing->validateSaleFields($data);

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            $slug = 'product-'.Str::random(6);
        }

        $exists = HwProduct::withTrashed()
            ->where('slug', $slug)
            ->when($product, fn ($q) => $q->where('id', '!=', $product->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'این نامک قبلاً ثبت شده است.']);
        }

        $sku = trim((string) ($data['sku'] ?? '')) ?: null;
        if ($sku) {
            $skuExists = HwProduct::withTrashed()
                ->where('sku', $sku)
                ->when($product, fn ($q) => $q->where('id', '!=', $product->id))
                ->exists();
            if ($skuExists) {
                throw ValidationException::withMessages(['sku' => 'این کد محصول تکراری است.']);
            }
        }

        $categoryIds = array_values(array_unique(array_map('intval', $data['category_ids'] ?? [])));
        $primaryCategoryId = isset($data['primary_category_id']) ? (int) $data['primary_category_id'] : ($categoryIds[0] ?? null);
        if ($primaryCategoryId && ! in_array($primaryCategoryId, $categoryIds, true)) {
            $categoryIds[] = $primaryCategoryId;
        }

        $description = $this->sanitizeHtml((string) ($data['description'] ?? ''));

        return DB::transaction(function () use ($product, $data, $name, $slug, $sku, $categoryIds, $primaryCategoryId, $description, $user) {
            $payload = [
                'brand_id' => $data['brand_id'] ?: null,
                'name' => $name,
                'slug' => $slug,
                'sku' => $sku,
                'barcode' => $data['barcode'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $description,
                'regular_price' => (float) ($data['regular_price'] ?? 0),
                'sale_price' => ($data['sale_price'] ?? '') === '' || $data['sale_price'] === null ? null : (float) $data['sale_price'],
                'sale_starts_at' => $data['sale_starts_at'] ?: null,
                'sale_ends_at' => $data['sale_ends_at'] ?: null,
                'manage_stock' => (bool) ($data['manage_stock'] ?? true),
                'stock_qty' => (int) ($data['stock_qty'] ?? 0),
                'stock_status' => $data['stock_status'] ?? HwProduct::STOCK_IN,
                'allow_backorder' => (bool) ($data['allow_backorder'] ?? false),
                'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 5),
                'publish_status' => $data['publish_status'] ?? HwProduct::PUBLISH_DRAFT,
                'show_in_shop' => (bool) ($data['show_in_shop'] ?? true),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'product_type' => $data['product_type'] ?? HwProduct::TYPE_SIMPLE,
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'og_image_path' => $data['og_image_path'] ?? null,
                'canonical_url' => $data['canonical_url'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ];

            if ($product) {
                $product->update($payload);
            } else {
                $product = HwProduct::create($payload);
            }

            $sync = [];
            foreach ($categoryIds as $cid) {
                $sync[$cid] = ['is_primary' => $cid === $primaryCategoryId];
            }
            $product->categories()->sync($sync);

            $this->syncAttributes($product, $data['attributes'] ?? []);

            if ($product->manage_stock) {
                $this->inventory->syncProductQty($product, (int) $product->stock_qty, $user->id, 'تنظیم موجودی از فرم محصول');
            }

            ActivityLogger::log('hardware_product_saved', 'محصول سخت‌افزار ذخیره شد: '.$product->name, 'hardware', $product);

            return $product->fresh(['brand', 'categories', 'images', 'attributeValues.attribute', 'attributeValues.value']);
        });
    }

    public function duplicate(HwProduct $product, $user): HwProduct
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        $data = $product->only([
            'brand_id', 'short_description', 'description', 'regular_price', 'sale_price',
            'sale_starts_at', 'sale_ends_at', 'manage_stock', 'stock_qty', 'stock_status',
            'allow_backorder', 'low_stock_threshold', 'show_in_shop', 'is_featured',
            'product_type', 'meta_title', 'meta_description', 'sort_order',
        ]);
        $data['name'] = $product->name.' (کپی)';
        $data['slug'] = $product->slug.'-copy-'.Str::lower(Str::random(4));
        $data['sku'] = $product->sku ? $product->sku.'-COPY' : null;
        $data['publish_status'] = HwProduct::PUBLISH_DRAFT;
        $data['category_ids'] = $product->categories->pluck('id')->all();
        $data['primary_category_id'] = $product->categories->firstWhere('pivot.is_primary', true)?->id
            ?? $product->categories->first()?->id;
        $data['attributes'] = $product->attributeValues->map(fn ($row) => [
            'attribute_id' => $row->attribute_id,
            'attribute_value_id' => $row->attribute_value_id,
            'custom_value' => $row->custom_value,
            'sort_order' => $row->sort_order,
            'show_on_product' => $row->show_on_product,
            'is_filterable' => $row->is_filterable,
        ])->all();

        return $this->save(null, $data, $user);
    }

    public function delete(HwProduct $product, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        $ordered = \Packages\Sales\Models\OrderItem::query()
            ->where('line_kind', 'hardware_product')
            ->where('metadata->product_id', $product->id)
            ->exists();

        if ($ordered) {
            $product->update([
                'publish_status' => HwProduct::PUBLISH_DISABLED,
                'show_in_shop' => false,
            ]);
            $product->delete();

            return;
        }

        foreach ($product->images as $image) {
            $this->deleteImageFile($image->path);
            $this->deleteImageFile($image->thumb_path);
        }

        $product->forceDelete();
    }

    public function syncAttributes(HwProduct $product, array $rows): void
    {
        HwProductAttributeValue::where('product_id', $product->id)->delete();

        foreach ($rows as $index => $row) {
            $attributeId = (int) ($row['attribute_id'] ?? 0);
            if ($attributeId <= 0) {
                continue;
            }

            HwProductAttributeValue::create([
                'product_id' => $product->id,
                'attribute_id' => $attributeId,
                'attribute_value_id' => $row['attribute_value_id'] ?: null,
                'custom_value' => $row['custom_value'] ?? null,
                'sort_order' => (int) ($row['sort_order'] ?? $index),
                'show_on_product' => (bool) ($row['show_on_product'] ?? true),
                'is_filterable' => (bool) ($row['is_filterable'] ?? true),
            ]);
        }
    }

    public function addImages(HwProduct $product, array $storedPaths, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $sort = (int) $product->images()->max('sort_order');

        foreach ($storedPaths as $path) {
            $sort++;
            HwProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'thumb_path' => $path,
                'is_primary' => ! $hasPrimary,
                'sort_order' => $sort,
            ]);
            $hasPrimary = true;
        }
    }

    public function reorderImages(HwProduct $product, array $orderedIds, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        foreach ($orderedIds as $index => $id) {
            HwProductImage::where('product_id', $product->id)
                ->where('id', (int) $id)
                ->update(['sort_order' => (int) $index]);
        }
    }

    public function makePrimaryImage(HwProduct $product, int $imageId, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        DB::transaction(function () use ($product, $imageId) {
            HwProductImage::where('product_id', $product->id)->update(['is_primary' => false]);
            HwProductImage::where('product_id', $product->id)->where('id', $imageId)->update(['is_primary' => true]);
        });
    }

    public function deleteImage(HwProduct $product, int $imageId, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        $image = HwProductImage::where('product_id', $product->id)->where('id', $imageId)->firstOrFail();
        $wasPrimary = $image->is_primary;
        $this->deleteImageFile($image->path);
        $this->deleteImageFile($image->thumb_path);
        $image->delete();

        if ($wasPrimary) {
            $next = $product->images()->orderBy('sort_order')->first();
            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }
    }

    public function saveVariation(HwProduct $product, array $data, $user, ?HwProductVariation $variation = null): HwProductVariation
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');

        $payload = [
            'product_id' => $product->id,
            'sku' => $data['sku'] ?: null,
            'label' => $data['label'] ?? null,
            'option_map' => $data['option_map'] ?? null,
            'price' => ($data['price'] ?? '') === '' ? null : (float) $data['price'],
            'sale_price' => ($data['sale_price'] ?? '') === '' ? null : (float) $data['sale_price'],
            'manage_stock' => (bool) ($data['manage_stock'] ?? true),
            'stock_qty' => (int) ($data['stock_qty'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        if ($variation) {
            $variation->update($payload);

            return $variation->fresh();
        }

        $product->update(['product_type' => HwProduct::TYPE_VARIABLE]);

        return HwProductVariation::create($payload);
    }

    public function deleteVariation(HwProduct $product, int $variationId, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/products');
        HwProductVariation::where('product_id', $product->id)->where('id', $variationId)->delete();
        if ($product->variations()->count() === 0) {
            $product->update(['product_type' => HwProduct::TYPE_SIMPLE]);
        }
    }

    private function deleteImageFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function sanitizeHtml(string $html): string
    {
        $allowed = '<p><br><strong><b><em><i><ul><ol><li><h2><h3><h4><table><thead><tbody><tr><th><td><a><img>';

        return strip_tags($html, $allowed);
    }
}
