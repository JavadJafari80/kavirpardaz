<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwBrand;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HardwareBrandService
{
    public function __construct(private HardwareAccessService $access) {}

    public function save(?HwBrand $brand, array $data, $user): HwBrand
    {
        $this->access->assertCanAccess($user, 'admin/hardware/brands');

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'نام برند الزامی است.']);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            $slug = 'brand-'.Str::random(6);
        }

        $exists = HwBrand::withTrashed()
            ->where('slug', $slug)
            ->when($brand, fn ($q) => $q->where('id', '!=', $brand->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['slug' => 'این نامک قبلاً ثبت شده است.']);
        }

        return DB::transaction(function () use ($brand, $data, $name, $slug, $user) {
            $payload = [
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'website' => $data['website'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ];

            if (array_key_exists('logo_path', $data)) {
                $payload['logo_path'] = $data['logo_path'];
            }

            if ($brand) {
                $brand->update($payload);
            } else {
                $brand = HwBrand::create($payload);
            }

            ActivityLogger::log('hardware_brand_saved', 'برند سخت‌افزار ذخیره شد: '.$brand->name, 'hardware', $brand);

            return $brand->fresh();
        });
    }

    public function delete(HwBrand $brand, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/hardware/brands');

        if ($brand->products()->exists()) {
            throw ValidationException::withMessages([
                'brand' => 'این برند محصول دارد و قابل حذف نیست.',
            ]);
        }

        $brand->delete();
        ActivityLogger::log('hardware_brand_deleted', 'برند حذف شد: '.$brand->name, 'hardware', $brand);
    }
}
