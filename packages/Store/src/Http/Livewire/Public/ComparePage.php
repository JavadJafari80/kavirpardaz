<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductComparison;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

class ComparePage extends Component
{
    public function mount(): void
    {
        $addId = (int) request()->query('add', 0);
        if ($addId > 0) {
            $this->add($addId);
        }
    }

    public function add(int $productId): void
    {
        $token = $this->token();
        $exists = StoreProductComparison::query()
            ->when(Auth::id(), fn ($q) => $q->where('user_id', Auth::id()), fn ($q) => $q->where('guest_token', $token))
            ->where('product_id', $productId)
            ->exists();

        if (! $exists) {
            $count = StoreProductComparison::query()
                ->when(Auth::id(), fn ($q) => $q->where('user_id', Auth::id()), fn ($q) => $q->where('guest_token', $token))
                ->count();
            if ($count >= 4) {
                session()->flash('error', 'حداکثر ۴ محصول برای مقایسه.');

                return;
            }
            StoreProductComparison::create([
                'user_id' => Auth::id(),
                'guest_token' => Auth::id() ? null : $token,
                'product_id' => $productId,
            ]);
        }
    }

    public function remove(int $productId): void
    {
        $token = $this->token();
        StoreProductComparison::query()
            ->when(Auth::id(), fn ($q) => $q->where('user_id', Auth::id()), fn ($q) => $q->where('guest_token', $token))
            ->where('product_id', $productId)
            ->delete();
    }

    private function token(): string
    {
        $token = session('store_compare_token');
        if (! $token) {
            $token = Str::random(32);
            session(['store_compare_token' => $token]);
        }

        return $token;
    }

    public function render()
    {
        $token = $this->token();
        $ids = StoreProductComparison::query()
            ->when(Auth::id(), fn ($q) => $q->where('user_id', Auth::id()), fn ($q) => $q->where('guest_token', $token))
            ->pluck('product_id');

        $products = StoreProduct::with(['attributeValues.attribute', 'attributeValues.value', 'brand'])
            ->whereIn('id', $ids)
            ->get();

        return view('livewire.public.shop.compare-page', compact('products'))
            ->layout('layouts.public');
    }
}
