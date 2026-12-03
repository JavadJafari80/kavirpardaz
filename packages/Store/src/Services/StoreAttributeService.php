<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreAttribute;
use Packages\Store\Models\StoreAttributeValue;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreAttributeService
{
    public function __construct(private StoreAccessService $access) {}

    public function saveAttribute(?StoreAttribute $attribute, array $data, $user): StoreAttribute
    {
        $this->access->assertCanAccess($user, 'admin/store/attributes');

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'نام ویژگی الزامی است.']);
        }

        $type = (string) ($data['type'] ?? StoreAttribute::TYPE_SELECT);
        if (! isset(StoreAttribute::TYPES[$type])) {
            throw ValidationException::withMessages(['type' => 'نوع ویژگی نامعتبر است.']);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            $slug = 'attr-'.Str::random(6);
        }

        $exists = StoreAttribute::withTrashed()
            ->where('slug', $slug)
            ->when($attribute, fn ($q) => $q->where('id', '!=', $attribute->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'این نامک قبلاً ثبت شده است.']);
        }

        return DB::transaction(function () use ($attribute, $data, $name, $slug, $type, $user) {
            $payload = [
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'type' => $type,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_filterable' => (bool) ($data['is_filterable'] ?? true),
                'show_on_product' => (bool) ($data['show_on_product'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ];

            if ($attribute) {
                $attribute->update($payload);
            } else {
                $attribute = StoreAttribute::create($payload);
            }

            $categoryIds = array_map('intval', $data['category_ids'] ?? []);
            $attribute->categories()->sync($categoryIds);

            ActivityLogger::log('store_attribute_saved', 'ویژگی ذخیره شد: '.$attribute->name, 'store', $attribute);

            return $attribute->fresh(['values', 'categories']);
        });
    }

    public function saveValue(StoreAttribute $attribute, ?StoreAttributeValue $value, array $data, $user): StoreAttributeValue
    {
        $this->access->assertCanAccess($user, 'admin/store/attributes');

        $label = trim((string) ($data['value'] ?? ''));
        if ($label === '') {
            throw ValidationException::withMessages(['value' => 'مقدار ویژگی الزامی است.']);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($label);
        if ($slug === '') {
            $slug = 'val-'.Str::random(6);
        }

        $exists = StoreAttributeValue::query()
            ->where('attribute_id', $attribute->id)
            ->where('slug', $slug)
            ->when($value, fn ($q) => $q->where('id', '!=', $value->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'این مقدار تکراری است.']);
        }

        $payload = [
            'attribute_id' => $attribute->id,
            'value' => $label,
            'slug' => $slug,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        if ($value) {
            $value->update($payload);
        } else {
            $value = StoreAttributeValue::create($payload);
        }

        return $value->fresh();
    }

    public function deleteAttribute(StoreAttribute $attribute, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/attributes');

        if (\Packages\Store\Models\StoreProductAttributeValue::where('attribute_id', $attribute->id)->exists()) {
            throw ValidationException::withMessages([
                'attribute' => 'این ویژگی روی محصول استفاده شده و قابل حذف نیست.',
            ]);
        }

        $attribute->values()->delete();
        $attribute->categories()->detach();
        $attribute->delete();
    }

    public function deleteValue(StoreAttributeValue $value, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/attributes');

        if (\Packages\Store\Models\StoreProductAttributeValue::where('attribute_value_id', $value->id)->exists()) {
            throw ValidationException::withMessages([
                'value' => 'این مقدار روی محصول استفاده شده است.',
            ]);
        }

        $value->delete();
    }

    public function reorderValues(StoreAttribute $attribute, array $orderedIds, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/attributes');

        foreach ($orderedIds as $index => $id) {
            StoreAttributeValue::where('attribute_id', $attribute->id)
                ->where('id', (int) $id)
                ->update(['sort_order' => (int) $index]);
        }
    }
}
