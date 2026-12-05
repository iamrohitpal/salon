<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\Booking;
use App\Models\BookingReservation;
use App\Models\Salon;
use App\Models\SalonHoliday;
use App\Models\SalonHour;
use App\Models\SalonService;
use App\Models\Worker;
use App\Models\WorkerHoliday;
use App\Models\WorkerSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Compute real-time available time slots for a salon on a given date.
     *
     * @return array<int, array{time: string, label: string, start_at: string, end_at: string, available_worker_ids: array<int, int>}>
     */
    public function getAvailableSlots(
        Salon $salon,
        string $date,
        array $serviceIds,
        ?int $workerId = null,
        ?string $sessionToken = null,
        ?int $ignoreBookingId = null
    ): array {
        if ($salon->status !== 'active') {
            return [];
        }

        $targetDate = Carbon::parse($date)->startOfDay();
        if ($targetDate->lt(now()->startOfDay())) {
            return [];
        }

        // Check salon holiday
        if (SalonHoliday::where('salon_id', $salon->id)->whereDate('holiday_date', $targetDate)->exists()) {
            return [];
        }

        $dayOfWeek = $targetDate->dayOfWeek;
        $salonHour = SalonHour::where('salon_id', $salon->id)
            ->where('day_of_week', $dayOfWeek)
            ->first();

        if (! $salonHour || $salonHour->is_closed) {
            return [];
        }

        $services = SalonService::where('salon_id', $salon->id)
            ->whereIn('id', $serviceIds)
            ->where('is_active', true)
            ->get();

        if ($services->isEmpty() || $services->count() !== count(array_unique($serviceIds))) {
            return [];
        }

        $totalDuration = (int) $services->sum(fn ($s) => $s->duration_minutes + $s->buffer_minutes);
        if ($totalDuration <= 0) {
            $totalDuration = 30;
        }

        $candidates = $this->resolveCandidateWorkers($salon, $services, $workerId);
        if ($candidates->isEmpty()) {
            return [];
        }

        $workerIds = $candidates->pluck('id')->all();

        $schedules = WorkerSchedule::whereIn('worker_id', $workerIds)
            ->where('day_of_week', $dayOfWeek)
            ->get()
            ->keyBy('worker_id');

        $workerHolidays = WorkerHoliday::whereIn('worker_id', $workerIds)
            ->whereDate('holiday_date', $targetDate)
            ->pluck('worker_id')
            ->flip();

        $blockedSlots = BlockedSlot::where('salon_id', $salon->id)
            ->whereDate('blocked_date', $targetDate)
            ->get();

        $existingBookings = Booking::where('salon_id', $salon->id)
            ->whereDate('booking_date', $targetDate)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->get();

        $activeReservations = BookingReservation::where('salon_id', $salon->id)
            ->where('expires_at', '>', now())
            ->when($sessionToken, fn ($q) => $q->where('session_token', '!=', $sessionToken))
            ->get();

        $salonOpen = Carbon::parse($targetDate->toDateString() . ' ' . $salonHour->open_time);
        $salonClose = Carbon::parse($targetDate->toDateString() . ' ' . $salonHour->close_time);
        $interval = max(15, (int) ($salon->slot_interval_minutes ?: 30));

        $slots = [];
        $cursor = $salonOpen->copy();
        $nowBuffer = now()->addMinutes(15);

        while ($cursor->copy()->addMinutes($totalDuration)->lte($salonClose)) {
            $slotStart = $cursor->copy();
            $slotEnd = $cursor->copy()->addMinutes($totalDuration);

            if ($targetDate->isToday() && $slotStart->lt($nowBuffer)) {
                $cursor->addMinutes($interval);
                continue;
            }

            // Salon-wide block check
            $salonBlocked = $blockedSlots->contains(function ($b) use ($targetDate, $slotStart, $slotEnd) {
                if ($b->worker_id !== null) {
                    return false;
                }
                $bStart = Carbon::parse($targetDate->toDateString() . ' ' . $b->start_time);
                $bEnd = Carbon::parse($targetDate->toDateString() . ' ' . $b->end_time);
                return $slotStart->lt($bEnd) && $slotEnd->gt($bStart);
            });

            if ($salonBlocked) {
                $cursor->addMinutes($interval);
                continue;
            }

            $availableWorkerIds = [];
            foreach ($candidates as $worker) {
                if ($workerHolidays->has($worker->id)) {
                    continue;
                }
                $sched = $schedules->get($worker->id);
                if ($sched && $sched->is_off) {
                    continue;
                }
                if ($sched) {
                    $wStart = Carbon::parse($targetDate->toDateString() . ' ' . $sched->start_time);
                    $wEnd = Carbon::parse($targetDate->toDateString() . ' ' . $sched->end_time);
                    if ($slotStart->lt($wStart) || $slotEnd->gt($wEnd)) {
                        continue;
                    }
                    if ($sched->break_start_time && $sched->break_end_time) {
                        $brStart = Carbon::parse($targetDate->toDateString() . ' ' . $sched->break_start_time);
                        $brEnd = Carbon::parse($targetDate->toDateString() . ' ' . $sched->break_end_time);
                        if ($slotStart->lt($brEnd) && $slotEnd->gt($brStart)) {
                            continue;
                        }
                    }
                }

                // Worker-specific blocked slots
                $workerBlocked = $blockedSlots->contains(function ($b) use ($worker, $targetDate, $slotStart, $slotEnd) {
                    if ($b->worker_id !== $worker->id) {
                        return false;
                    }
                    $bStart = Carbon::parse($targetDate->toDateString() . ' ' . $b->start_time);
                    $bEnd = Carbon::parse($targetDate->toDateString() . ' ' . $b->end_time);
                    return $slotStart->lt($bEnd) && $slotEnd->gt($bStart);
                });
                if ($workerBlocked) {
                    continue;
                }

                // Existing booking overlap
                $hasBookingOverlap = $existingBookings->contains(function ($bk) use ($worker, $slotStart, $slotEnd) {
                    if ($bk->worker_id !== $worker->id) {
                        return false;
                    }
                    return $slotStart->lt($bk->end_at) && $slotEnd->gt($bk->start_at);
                });
                if ($hasBookingOverlap) {
                    continue;
                }

                // Active reservation overlap
                $hasResOverlap = $activeReservations->contains(function ($res) use ($worker, $slotStart, $slotEnd) {
                    if ($res->worker_id !== null && $res->worker_id !== $worker->id) {
                        return false;
                    }
                    return $slotStart->lt($res->end_at) && $slotEnd->gt($res->start_at);
                });
                if ($hasResOverlap) {
                    continue;
                }

                $availableWorkerIds[] = $worker->id;
            }

            if (! empty($availableWorkerIds)) {
                $slots[] = [
                    'time' => $slotStart->format('H:i'),
                    'label' => $slotStart->format('h:i A'),
                    'start_at' => $slotStart->toIso8601String(),
                    'end_at' => $slotEnd->toIso8601String(),
                    'available_worker_ids' => $availableWorkerIds,
                ];
            }

            $cursor->addMinutes($interval);
        }

        return $slots;
    }

    protected function resolveCandidateWorkers(Salon $salon, Collection $services, ?int $workerId): Collection
    {
        $query = Worker::where('salon_id', $salon->id)
            ->where('is_active', true)
            ->with('services:id');

        if ($workerId) {
            $query->where('id', $workerId);
        }

        $workers = $query->get();
        $requiredServiceIds = $services->pluck('id')->all();

        return $workers->filter(function (Worker $worker) use ($requiredServiceIds) {
            $assigned = $worker->services->pluck('id')->all();
            if (empty($assigned)) {
                return true; // Worker with no explicit restrictions can perform salon services
            }
            return empty(array_diff($requiredServiceIds, $assigned));
        })->values();
    }
}
