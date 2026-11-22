<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwAttribute;
use App\Models\Hardware\HwAttributeValue;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HardwareAttributeService
{
    public function __construct(private HardwareAccessService $access) {}

    public function saveAttribute(?HwAttribute $attribute, array $data, $user): HwAttribute
    {
        $this->access->assertCanAccess($user, 'admin/hardware/attributes');

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'نام ویژگی الزامی است.']);
        }

        $type = (string) ($data['type'] ?? HwAttribute::TYPE_SELECT);
        if (! isset(HwAttribute::TYPES[$type])) {
            throw ValidationException::withMessages(['type' => 'نوع ویژگی نامعتبر است.']);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            $slug = 'attr-'.Str::random(6);
        }

        $exists = HwAttribute::withTrashed()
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
                $attribute = HwAttribute::create($payload);
            }

            $categoryIds = array_map('intval', $data['category_ids'] ?? []);
            $attribute->categories()->sync($categoryIds);

            ActivityLogger::log('hardware_attribute_saved', 'ویژگی ذخیره شد: '.$attribute->name, 'hardware', $attribute);

            return $attribute->fresh(['values', 'categories']);
        });
    }

    public function saveValue(HwAttribute $attribute, ?HwAttributeValue $value, array $data, $user): HwAttributeValue
    {
        $this->access->assertCanAccess($user, 'admin/hardware/attributes');

        $label = trim((string) ($data['value'] ?? ''));
        if ($label === '') {
            throw ValidationException::withMessages(['value' => 'مقدار ویژگی الزامی است.']);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($label);
        if ($slug === '') {
            $slug = 'val-'.Str::random(6);
        }

        $exists = HwAttributeValue::query()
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
            $value = HwAttributeValue::create($payload);
        }

        return $value->fresh();
    }

    public function deleteAttribute(HwAttribute $attribute, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/attributes');

        if (\App\Models\Hardware\HwProductAttributeValue::where('attribute_id', $attribute->id)->exists()) {
            throw ValidationException::withMessages([
                'attribute' => 'این ویژگی روی محصول استفاده شده و قابل حذف نیست.',
            ]);
        }

        $attribute->values()->delete();
        $attribute->categories()->detach();
        $attribute->delete();
    }

    public function deleteValue(HwAttributeValue $value, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/attributes');

        if (\App\Models\Hardware\HwProductAttributeValue::where('attribute_value_id', $value->id)->exists()) {
            throw ValidationException::withMessages([
                'value' => 'این مقدار روی محصول استفاده شده است.',
            ]);
        }

        $value->delete();
    }

    public function reorderValues(HwAttribute $attribute, array $orderedIds, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/attributes');

        foreach ($orderedIds as $index => $id) {
            HwAttributeValue::where('attribute_id', $attribute->id)
                ->where('id', (int) $id)
                ->update(['sort_order' => (int) $index]);
        }
    }
}
