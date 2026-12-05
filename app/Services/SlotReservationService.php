<?php

namespace App\Services;

use App\Models\BookingReservation;
use App\Models\Salon;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SlotReservationService
{
    public function reserve(
        Salon $salon,
        ?int $workerId,
        Carbon $startAt,
        Carbon $endAt,
        string $sessionToken,
        ?int $customerId = null,
        int $holdMinutes = 10
    ): BookingReservation {
        return DB::transaction(function () use ($salon, $workerId, $startAt, $endAt, $sessionToken, $customerId, $holdMinutes) {
            $this->purgeExpired();

            // Release previous holds by this session
            BookingReservation::where('session_token', $sessionToken)->delete();

            return BookingReservation::create([
                'salon_id' => $salon->id,
                'worker_id' => $workerId,
                'customer_id' => $customerId,
                'session_token' => $sessionToken,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'expires_at' => now()->addMinutes($holdMinutes),
            ]);
        });
    }

    public function releaseForSession(string $sessionToken): void
    {
        BookingReservation::where('session_token', $sessionToken)->delete();
    }

    public function purgeExpired(): int
    {
        return BookingReservation::where('expires_at', '<=', now())->delete();
    }
}
