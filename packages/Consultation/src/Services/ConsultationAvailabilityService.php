<?php

namespace Packages\Consultation\Services;

use Packages\Consultation\Models\ConsultationBlockedSlot;
use Packages\Consultation\Models\ConsultationReservation;
use Packages\Consultation\Models\ConsultationWorkingHour;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * موتور زمان‌بندی — همه بررسی‌ها سمت سرور.
 *
 * محاسبه ساعت‌های آزاد یک روز معین با رعایت:
 * بازه‌های کاری هفته، فاصله بین جلسات (buffer)، ظرفیت هم‌زمان،
 * تعطیلات و مسدودسازی‌ها، رزروهای اشغال (pending معتبر + confirmed + in_progress)
 * و جلوگیری از رزرو در گذشته.
 */
class ConsultationAvailabilityService
{
    /**
     * @return array{closed: bool, reason: ?string, slots: array<int, array{start: string, end: string, remaining: int}>}
     */
    public function slotsFor(CarbonInterface $date, int $durationMinutes): array
    {
        $slotMinutes = ConsultationSettings::slotMinutes();
        $globalBuffer = ConsultationSettings::bufferMinutes();
        $leadHours = ConsultationSettings::minLeadHours();
        $horizonDays = ConsultationSettings::bookingHorizonDays();

        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();
        $now = now();

        if ($date->lt($now->copy()->startOfDay())) {
            return ['closed' => true, 'reason' => 'تاریخ در گذشته است.', 'slots' => []];
        }

        if ($dayStart->gt($now->copy()->addDays($horizonDays))) {
            return ['closed' => true, 'reason' => 'رزرو برای این تاریخ فعال نیست.', 'slots' => []];
        }

        // بازه‌های کاری آن روز هفته
        $ranges = ConsultationWorkingHour::query()
            ->active()
            ->where('day_of_week', $date->dayOfWeek)
            ->orderBy('start_time')
            ->get();

        if ($ranges->isEmpty()) {
            return ['closed' => true, 'reason' => 'در این روز، جلسه‌ای برگزار نمی‌شود.', 'slots' => []];
        }

        // تعطیلی کل روز؟
        $blocks = ConsultationBlockedSlot::query()->whereDate('date', $dayStart->toDateString())->get();
        foreach ($blocks as $block) {
            if ($block->start_time === null || $block->end_time === null) {
                return ['closed' => true, 'reason' => 'این تاریخ تعطیل یا مسدود است.', 'slots' => []];
            }
        }

        // رزروهای اشغال این روز (رزرو موقتِ منقضی خودبه‌خود آزاد می‌شود)
        $this->expireOverduePending($dayStart, $dayEnd);

        $occupied = ConsultationReservation::query()
            ->whereIn('status', ConsultationReservation::OCCUPYING)
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get(['starts_at', 'ends_at']);

        $slots = [];
        foreach ($ranges as $range) {
            $capacity = max(1, (int) $range->capacity);
            $buffer = max($globalBuffer, (int) $range->buffer_minutes);

            $rangeStart = Carbon::parse($dayStart->format('Y-m-d').' '.$range->start_time);
            $rangeEnd = Carbon::parse($dayStart->format('Y-m-d').' '.$range->end_time);

            // برش بازه با مسدودسازی‌های ساعتی
            foreach ($blocks as $block) {
                if ($block->start_time !== null && $block->end_time !== null) {
                    $blockStart = Carbon::parse($dayStart->format('Y-m-d').' '.$block->start_time);
                    $blockEnd = Carbon::parse($dayStart->format('Y-m-d').' '.$block->end_time);
                    if ($blockEnd > $rangeStart && $blockStart < $rangeEnd) {
                        // بازه کاری به دو تکه بالایی/پایینی تقسیم می‌شود
                        $this->collectSlots($dayStart, $rangeStart, $rangeEnd, $capacity, $buffer, $durationMinutes, $slotMinutes, $occupied, $now, $leadHours, $slots, $blockStart, $blockEnd);
                        continue 2;
                    }
                }
            }

            $this->collectSlots($dayStart, $rangeStart, $rangeEnd, $capacity, $buffer, $durationMinutes, $slotMinutes, $occupied, $now, $leadHours, $slots, null, null);
        }

        usort($slots, fn ($a, $b) => strcmp($a['start'], $b['start']));

        return ['closed' => false, 'reason' => null, 'slots' => array_values($slots)];
    }

    /**
     * تولید گام‌های یک بازه کاری با رعایت مسدودسازی ساعتی، ظرفیت و فاصله بین جلسات
     */
    private function collectSlots(
        CarbonInterface $dayStart,
        Carbon $rangeStart,
        Carbon $rangeEnd,
        int $capacity,
        int $buffer,
        int $durationMinutes,
        int $slotMinutes,
        $occupied,
        CarbonInterface $now,
        int $leadHours,
        array &$slots,
        ?Carbon $blockStart,
        ?Carbon $blockEnd,
    ): void {
        $cursor = $rangeStart->copy();
        $minStart = $now->copy()->addHours($leadHours);

        while ($cursor->copy()->addMinutes($durationMinutes)->lte($rangeEnd)) {
            $slotStart = $cursor->copy();
            $slotEnd = $cursor->copy()->addMinutes($durationMinutes);

            $inBlock = $blockStart !== null && $slotStart->lt($blockEnd) && $slotEnd->gt($blockStart);

            if (! $inBlock && $slotStart->gte($minStart)) {
                $conflicts = 0;
                foreach ($occupied as $reservation) {
                    // اشغال جلسه موجود با فاصله بین جلسات گسترش می‌یابد
                    $resStart = $reservation->starts_at->copy()->subMinutes($buffer);
                    $resEnd = $reservation->ends_at->copy()->addMinutes($buffer);
                    if ($slotStart->lt($resEnd) && $slotEnd->gt($resStart)) {
                        $conflicts++;
                    }
                }

                if ($conflicts < $capacity) {
                    $slots[] = [
                        'start' => $slotStart->format('H:i'),
                        'end' => $slotEnd->format('H:i'),
                        'remaining' => $capacity - $conflicts,
                    ];
                }
            }

            $cursor->addMinutes($slotMinutes);
        }
    }

    /**
     * بررسی آزاد بودن یک بازه مشخص در لحظه ثبت — باید داخل Transaction
     * همراه با lockForUpdates فراخوانی شود.
     */
    public function isRangeAvailable(CarbonInterface $startsAt, int $durationMinutes, ?int $excludeReservationId = null, ?int $consultantId = null): bool
    {
        $endsAt = $startsAt->copy()->addMinutes($durationMinutes);

        // بازه نباید در گذشته یا بیرون افق رزرو باشد
        $leadHours = ConsultationSettings::minLeadHours();
        if ($startsAt->lt(now()->addHours($leadHours))) {
            return false;
        }
        if ($startsAt->gt(now()->addDays(ConsultationSettings::bookingHorizonDays()))) {
            return false;
        }

        // تعطیل/مسدود؟
        $blocks = ConsultationBlockedSlot::query()->whereDate('date', $startsAt->toDateString())->get();
        foreach ($blocks as $block) {
            if ($block->start_time === null || $block->end_time === null) {
                return false; // کل روز بسته
            }
            $blockStart = Carbon::parse($startsAt->format('Y-m-d').' '.$block->start_time);
            $blockEnd = Carbon::parse($startsAt->format('Y-m-d').' '.$block->end_time);
            if ($startsAt->lt($blockEnd) && $endsAt->gt($blockStart)) {
                return false;
            }
        }

        // بازه کاری؟
        $buffer = ConsultationSettings::bufferMinutes();
        $ranges = ConsultationWorkingHour::query()
            ->active()
            ->where('day_of_week', $startsAt->dayOfWeek)
            ->get();

        $fits = false;
        foreach ($ranges as $range) {
            $rangeStart = Carbon::parse($startsAt->format('Y-m-d').' '.$range->start_time);
            $rangeEnd = Carbon::parse($startsAt->format('Y-m-d').' '.$range->end_time);
            if ($startsAt->gte($rangeStart) && $endsAt->lte($rangeEnd)) {
                $fits = true;
                break;
            }
        }
        if (! $fits) {
            return false;
        }

        // ظرفیت هم‌زمان با فاصله بین جلسات
        $capacity = null;
        foreach ($ranges as $range) {
            $rangeStart = Carbon::parse($startsAt->format('Y-m-d').' '.$range->start_time);
            $rangeEnd = Carbon::parse($startsAt->format('Y-m-d').' '.$range->end_time);
            if ($startsAt->gte($rangeStart) && $endsAt->lte($rangeEnd)) {
                $capacity = max(1, (int) $range->capacity);
                $buffer = max($buffer, (int) $range->buffer_minutes);
                break;
            }
        }

        $query = ConsultationReservation::query()
            ->whereIn('status', ConsultationReservation::OCCUPYING)
            ->where('starts_at', '<', $endsAt->copy()->addMinutes($buffer))
            ->where('ends_at', '>', $startsAt->copy()->subMinutes($buffer));

        if ($excludeReservationId) {
            $query->where('id', '!=', $excludeReservationId);
        }

        if ($consultantId !== null) {
            $query->where(fn ($q) => $q->whereNull('consultant_id')->orWhere('consultant_id', $consultantId));
        }

        return $query->lockForUpdate()->count() < $capacity;
    }

    /**
     * آزادسازی خودکار رزروهای موقتیِ گذشته از مهلت (lazy — در کنار کرون)
     */
    public function expireOverduePending($dayStart = null, $dayEnd = null): int
    {
        $query = ConsultationReservation::query()
            ->where('status', ConsultationReservation::STATUS_PENDING_PAYMENT)
            ->whereNotNull('payment_deadline_at')
            ->where('payment_deadline_at', '<', now());

        if ($dayStart && $dayEnd) {
            $query->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart);
        }

        $expired = $query->get();
        foreach ($expired as $reservation) {
            $reservation->update(['status' => ConsultationReservation::STATUS_EXPIRED]);
            $reservation->statusHistories()->create([
                'from_status' => ConsultationReservation::STATUS_PENDING_PAYMENT,
                'to_status' => ConsultationReservation::STATUS_EXPIRED,
                'user_id' => null,
                'note' => 'انقضای خودکار به دلیل عدم پرداخت تا پایان مهلت.',
            ]);
        }

        return $expired->count();
    }
}
