<?php

namespace Packages\Store\Http\Livewire\Public;

use App\Livewire\Concerns\WithProvinceCitySelect;
use Packages\Store\Models\StoreShippingMethod;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreCheckoutService;
use Packages\Store\Services\StoreCouponService;
use Packages\Store\Services\StoreShippingService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class StoreCheckout extends Component
{
    use WithProvinceCitySelect;

    public string $name = '';

    public string $mobile = '';

    public string $company = '';

    public string $nationalId = '';

    public string $province = '';

    public string $city = '';

    public string $postalCode = '';

    public string $addressLine = '';

    public string $shippingMethodId = '';

    public string $couponCode = '';

    public string $discountPreview = '0';

    public string $shippingPreview = '0';

    public function mount(StoreCartService $carts): void
    {
        $cart = $carts->resolveCart(request());
        if ($cart->items()->count() === 0) {
            $this->redirect(route('shop.cart'));
        }

        if (Auth::user()) {
            $this->name = Auth::user()->name;
            $this->mobile = (string) Auth::user()->phone;
            $this->city = (string) (Auth::user()->city ?? '');
            $this->hydrateProvinceCitySelect($this->city);
        }
    }

    public function applyCoupon(StoreCartService $carts, StoreCouponService $coupons): void
    {
        $totals = $carts->totals($carts->resolveCart(request()));
        $result = $coupons->resolve($this->couponCode, $totals['subtotal']);
        $this->discountPreview = $result['discount'];
        session()->flash('success', 'کد تخفیف اعمال شد.');
    }

    public function updatedShippingMethodId(StoreCartService $carts, StoreShippingService $shipping): void
    {
        $totals = $carts->totals($carts->resolveCart(request()));
        $this->shippingPreview = $shipping->quote(
            $this->shippingMethodId !== '' ? (int) $this->shippingMethodId : null,
            $totals['subtotal']
        );
    }

    public function submit(StoreCartService $carts, StoreCheckoutService $checkout): void
    {
        $this->validate(array_merge([
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'string', 'max:20'],
            'addressLine' => ['required', 'string', 'max:500'],
        ], $this->provinceCityValidationRules(required: true)), array_merge([
            'name.required' => 'نام را وارد کنید.',
            'mobile.required' => 'شماره موبایل را وارد کنید.',
            'addressLine.required' => 'آدرس کامل را وارد کنید.',
        ], $this->provinceCityValidationMessages()));

        $this->syncProvinceCityNames();

        $cart = $carts->resolveCart(request());
        $order = $checkout->createOrderFromCart(
            $cart,
            [
                'name' => $this->name,
                'mobile' => $this->mobile,
                'company' => $this->company,
                'national_id' => $this->nationalId,
            ],
            [
                'province' => $this->province,
                'city' => $this->city,
                'postal_code' => $this->postalCode,
                'address_line' => $this->addressLine,
                'full_name' => $this->name,
                'mobile' => $this->mobile,
            ],
            $this->shippingMethodId !== '' ? (int) $this->shippingMethodId : null,
            $this->couponCode,
            Auth::user()
        );

        $this->redirect(route('shop.payment.show', ['orderNumber' => $order->order_number, 'trackingCode' => $order->tracking_code]));
    }

    public function render(StoreCartService $carts)
    {
        $cart = $carts->resolveCart(request());
        $totals = $carts->totals($cart);
        $payable = bcadd(bcsub($totals['subtotal'], $this->discountPreview, 2), $this->shippingPreview, 2);

        return view('livewire.public.shop.hardware-checkout', array_merge([
            'totals' => $totals,
            'payable' => $payable,
            'methods' => StoreShippingMethod::where('is_active', true)->orderBy('sort_order')->get(),
        ], $this->provinceCitySelectData()))->layout('layouts.public');
    }
}
