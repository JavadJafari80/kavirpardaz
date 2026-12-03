<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductAttributeValue;
use Packages\Store\Models\StoreProductImage;
use Packages\Store\Models\StoreProductVariation;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreProductService
{
    public function __construct(
        private StoreAccessService $access,
        private StorePricingService $pricing,
        private StoreInventoryService $inventory,
    ) {}

    public function save(?StoreProduct $product, array $data, $user): StoreProduct
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw ValidationException::withMessages(['name' => 'عنوان محصول الزامی است.']);
        }

        $this->pricing->validateSaleFields($data);

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            $slug = 'product-'.Str::random(6);
        }

        $exists = StoreProduct::withTrashed()
            ->where('slug', $slug)
            ->when($product, fn ($q) => $q->where('id', '!=', $product->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'این نامک قبلاً ثبت شده است.']);
        }

        $sku = trim((string) ($data['sku'] ?? '')) ?: null;
        if ($sku) {
            $skuExists = StoreProduct::withTrashed()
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
                'brand_id' => ($data['brand_id'] ?? null) ?: null,
                'name' => $name,
                'slug' => $slug,
                'sku' => $sku,
                'barcode' => $data['barcode'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $description,
                'regular_price' => (float) ($data['regular_price'] ?? 0),
                'sale_price' => ($data['sale_price'] ?? '') === '' || $data['sale_price'] === null ? null : (float) $data['sale_price'],
                'sale_starts_at' => ($data['sale_starts_at'] ?? null) ?: null,
                'sale_ends_at' => ($data['sale_ends_at'] ?? null) ?: null,
                'manage_stock' => (bool) ($data['manage_stock'] ?? true),
                'stock_qty' => (int) ($data['stock_qty'] ?? 0),
                'stock_status' => $data['stock_status'] ?? StoreProduct::STOCK_IN,
                'allow_backorder' => (bool) ($data['allow_backorder'] ?? false),
                'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 5),
                'publish_status' => $data['publish_status'] ?? StoreProduct::PUBLISH_DRAFT,
                'show_in_shop' => (bool) ($data['show_in_shop'] ?? true),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'product_type' => $data['product_type'] ?? StoreProduct::TYPE_SIMPLE,
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'og_image_path' => $data['og_image_path'] ?? null,
                'canonical_url' => $data['canonical_url'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ];

            if ($product) {
                $product->update($payload);
            } else {
                $product = StoreProduct::create($payload);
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

            ActivityLogger::log('store_product_saved', 'محصول سخت‌افزار ذخیره شد: '.$product->name, 'store', $product);

            return $product->fresh(['brand', 'categories', 'images', 'attributeValues.attribute', 'attributeValues.value']);
        });
    }

    public function duplicate(StoreProduct $product, $user): StoreProduct
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        $data = $product->only([
            'brand_id', 'short_description', 'description', 'regular_price', 'sale_price',
            'sale_starts_at', 'sale_ends_at', 'manage_stock', 'stock_qty', 'stock_status',
            'allow_backorder', 'low_stock_threshold', 'show_in_shop', 'is_featured',
            'product_type', 'meta_title', 'meta_description', 'sort_order',
        ]);
        $data['name'] = $product->name.' (کپی)';
        $data['slug'] = $product->slug.'-copy-'.Str::lower(Str::random(4));
        $data['sku'] = $product->sku ? $product->sku.'-COPY' : null;
        $data['publish_status'] = StoreProduct::PUBLISH_DRAFT;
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

    public function delete(StoreProduct $product, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        $ordered = \Packages\Store\Models\StoreOrderItem::query()
            ->where('product_id', $product->id)
            ->exists();

        if ($ordered) {
            $product->update([
                'publish_status' => StoreProduct::PUBLISH_DISABLED,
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

    public function syncAttributes(StoreProduct $product, array $rows): void
    {
        StoreProductAttributeValue::where('product_id', $product->id)->delete();

        foreach ($rows as $index => $row) {
            $attributeId = (int) ($row['attribute_id'] ?? 0);
            if ($attributeId <= 0) {
                continue;
            }

            StoreProductAttributeValue::create([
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

    public function addImages(StoreProduct $product, array $storedPaths, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $sort = (int) $product->images()->max('sort_order');

        foreach ($storedPaths as $path) {
            $sort++;
            StoreProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'thumb_path' => $path,
                'is_primary' => ! $hasPrimary,
                'sort_order' => $sort,
            ]);
            $hasPrimary = true;
        }
    }

    public function reorderImages(StoreProduct $product, array $orderedIds, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        foreach ($orderedIds as $index => $id) {
            StoreProductImage::where('product_id', $product->id)
                ->where('id', (int) $id)
                ->update(['sort_order' => (int) $index]);
        }
    }

    public function makePrimaryImage(StoreProduct $product, int $imageId, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        DB::transaction(function () use ($product, $imageId) {
            StoreProductImage::where('product_id', $product->id)->update(['is_primary' => false]);
            StoreProductImage::where('product_id', $product->id)->where('id', $imageId)->update(['is_primary' => true]);
        });
    }

    public function deleteImage(StoreProduct $product, int $imageId, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        $image = StoreProductImage::where('product_id', $product->id)->where('id', $imageId)->firstOrFail();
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

    public function saveVariation(StoreProduct $product, array $data, $user, ?StoreProductVariation $variation = null): StoreProductVariation
    {
        $this->access->assertCanAccess($user, 'admin/store/products');

        $payload = [
            'product_id' => $product->id,
            'sku' => ($data['sku'] ?? null) ?: null,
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

        $product->update(['product_type' => StoreProduct::TYPE_VARIABLE]);

        return StoreProductVariation::create($payload);
    }

    public function deleteVariation(StoreProduct $product, int $variationId, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/products');
        StoreProductVariation::where('product_id', $product->id)->where('id', $variationId)->delete();
        if ($product->variations()->count() === 0) {
            $product->update(['product_type' => StoreProduct::TYPE_SIMPLE]);
        }
    }

    private function deleteImageFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function publicHtml(?string $html): string
    {
        return $this->sanitizeHtml((string) $html);
    }

    private function sanitizeHtml(string $html): string
    {
        $allowed = '<p><br><strong><b><em><i><ul><ol><li><h2><h3><h4><table><thead><tbody><tr><th><td><a><img>';
        $html = strip_tags($html, $allowed);
        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="kpa-store-html">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $root = $dom->getElementById('kpa-store-html');
        if (! $root) {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            return '';
        }

        $this->stripUnsafeAttributes($root);
        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $output;
    }

    private function stripUnsafeAttributes(\DOMNode $node): void
    {
        if (! $node->hasChildNodes()) {
            return;
        }

        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof \DOMElement) {
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = trim($attribute->value);
                $allowed = match (strtolower($child->tagName)) {
                    'a' => ['href', 'title'],
                    'img' => ['src', 'alt', 'title'],
                    default => [],
                };
                $dangerousUrl = in_array($name, ['href', 'src'], true)
                    && preg_match('/^\s*(javascript|data|vbscript)\s*:/i', $value) === 1;

                if (! in_array($name, $allowed, true) || $dangerousUrl || str_starts_with($name, 'on')) {
                    $child->removeAttribute($attribute->name);
                }
            }

            $this->stripUnsafeAttributes($child);
        }
    }
}
