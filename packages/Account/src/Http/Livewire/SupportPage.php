<?php

namespace Packages\Account\Http\Livewire;

use App\Helpers\FormatHelper;
use Packages\Settings\Helpers\SettingsHelper;
use Packages\Consultation\Models\ConsultationReservation;
use App\Services\Account\AccountService;
use Livewire\Attributes\Title;

class SupportPage extends AccountPage
{
    #[Title('پشتیبانی و درخواست‌ها | پنل کاربری')]
    public function render()
    {
        $user = auth()->user();
        $account = app(AccountService::class);

        // زیرساخت تیکت هنوز وجود ندارد — اما درخواست‌های واقعی مشتری
        // (سرنخ‌های ثبت‌شده از فرم تماس با شماره موبایل کاربر) و جلسات مشاوره
        // به‌عنوان تاریخچه درخواست‌ها با همین داده‌های واقعی نمایش داده می‌شوند.
        $contactRequests = collect();
        if (! empty($user->phone)) {
            $contactRequests = \Packages\Customers\Models\Lead::query()
                ->where('mobile', $user->phone)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        }

        $consultations = $account->reservationsQueryFor($user)
            ->with('topics')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('livewire.account.support-page', [
            'contactRequests' => $contactRequests,
            'consultations' => $consultations,
            'hasPhone' => ! empty($user->phone),
            'supportPhone' => SettingsHelper::get('contact_phone', ''),
            'supportEmail' => SettingsHelper::get('contact_email', ''),
            'address' => SettingsHelper::get('address', ''),
        ]);
    }
}
