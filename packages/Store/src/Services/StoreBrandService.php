<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreBrand;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreBrandService
{
    public function __construct(private StoreAccessService $access) {}

    public function save(?StoreBrand $brand, array $data, $user): StoreBrand
    {
        $this->access->assertCanAccess($user, 'admin/store/brands');

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'نام برند الزامی است.']);
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: Str::slug($name);
        if ($slug === '') {
            $slug = 'brand-'.Str::random(6);
        }

        $exists = StoreBrand::withTrashed()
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
                $brand = StoreBrand::create($payload);
            }

            ActivityLogger::log('store_brand_saved', 'برند سخت‌افزار ذخیره شد: '.$brand->name, 'store', $brand);

            return $brand->fresh();
        });
    }

    public function delete(StoreBrand $brand, $user): void
    {
        $this->access->assertCanAccess($user, 'admin/store/brands');

        if ($brand->products()->exists()) {
            throw ValidationException::withMessages([
                'brand' => 'این برند محصول دارد و قابل حذف نیست.',
            ]);
        }

        $brand->delete();
        ActivityLogger::log('store_brand_deleted', 'برند حذف شد: '.$brand->name, 'store', $brand);
    }
}
