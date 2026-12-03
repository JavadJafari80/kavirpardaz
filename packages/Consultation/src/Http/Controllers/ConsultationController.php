<?php

namespace Packages\Consultation\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Services\ConsultationPaymentCoordinator;
use Packages\Consultation\Services\ConsultationSettings;
use Illuminate\Http\Request;

/**
 * صفحات عمومی ماژول مشاوره: فرم رزرو، صفحه وضعیت و پرداخت مجدد.
 */
class ConsultationController extends Controller
{
    public function index()
    {
        return view('public.consultation');
    }

    /**
     * صفحه وضعیت رزرو — با شماره رزرو (غیرقابل حدس) دسترسی عمومی است.
     */
    public function status(string $number)
    {
        $reservation = ConsultationReservation::query()
            ->where('reservation_number', strtoupper($number))
            ->with(['topics', 'meetingType', 'order', 'statusHistories'])
            ->firstOrFail();

        // انقضای lazy اگر مهلت گذشته
        if ($reservation->isPaymentExpired()) {
            app(\Packages\Consultation\Services\ConsultationReservationService::class)->expirePending();
            $reservation->refresh();
        }

        return view('public.consultation-status', [
            'reservation' => $reservation,
            'statusLabel' => ConsultationReservation::STATUSES[$reservation->status] ?? $reservation->status,
            'cancellationPolicy' => ConsultationSettings::cancellationPolicy(),
            'reschedulePolicy' => ConsultationSettings::reschedulePolicy(),
        ]);
    }

    /**
     * ادامه/تلاش مجدد پرداخت — رزرو pending با سفارش قابل پرداخت
     */
    public function pay(string $number, Request $request, ConsultationPaymentCoordinator $coordinator)
    {
        $reservation = ConsultationReservation::query()
            ->where('reservation_number', strtoupper($number))
            ->firstOrFail();

        if ($reservation->status !== ConsultationReservation::STATUS_PENDING_PAYMENT) {
            return redirect()->route('consultation.status', ['number' => $reservation->reservation_number]);
        }

        if ($reservation->isPaymentExpired()) {
            return redirect()->route('consultation.status', ['number' => $reservation->reservation_number])
                ->withErrors(['payment' => 'مهلت پرداخت این رزرو به پایان رسیده است.']);
        }

        $response = $coordinator->startPayment($reservation);

        if ($response === null) {
            return redirect()->route('consultation.status', ['number' => $reservation->reservation_number])
                ->withErrors(['payment' => 'امکان شروع پرداخت نیست. لطفاً کمی بعد دوباره تلاش کنید.']);
        }

        return $response;
    }
}
