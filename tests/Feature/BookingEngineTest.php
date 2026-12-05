<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReservation;
use App\Models\Salon;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_availability_and_double_booking_prevention(): void
    {
        $salon = Salon::where('slug', 'atelier-lumiere-bandra')->first();
        $services = $salon->activeServices()->take(2)->get();
        $worker = $salon->activeWorkers()->first();
        $customer = User::where('email', 'customer@salonhub.in')->first();
        $date = now()->addDays(3)->toDateString();

        /** @var AvailabilityService $availability */
        $availability = app(AvailabilityService::class);
        $slots = $availability->getAvailableSlots($salon, $date, $services->pluck('id')->all(), $worker->id);

        $this->assertNotEmpty($slots);
        $chosenTime = $slots[0]['time'];

        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($customer, $salon, [
            'booking_date' => $date,
            'start_time' => $chosenTime,
            'service_ids' => $services->pluck('id')->all(),
            'worker_id' => $worker->id,
            'payment_method' => 'pay_at_salon',
        ]);

        $this->assertEquals('confirmed', $booking->status);
        $this->assertEquals(
            $services->sum('duration_minutes'),
            $booking->total_duration_minutes
        );

        // Attempting to book the exact same worker & overlapping time must fail
        $this->expectException(ValidationException::class);
        $bookingService->createBooking($customer, $salon, [
            'booking_date' => $date,
            'start_time' => $chosenTime,
            'service_ids' => [$services->first()->id],
            'worker_id' => $worker->id,
            'payment_method' => 'pay_at_salon',
        ]);
    }

    public function test_cancellation_releases_slot_and_coupon_applies_discount(): void
    {
        $salon = Salon::where('slug', 'atelier-lumiere-bandra')->first();
        $service = $salon->activeServices()->first();
        $worker = $salon->activeWorkers()->first();
        $customer = User::where('email', 'customer@salonhub.in')->first();
        $date = now()->addDays(4)->toDateString();

        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($customer, $salon, [
            'booking_date' => $date,
            'start_time' => '10:30',
            'service_ids' => [$service->id],
            'worker_id' => $worker->id,
            'coupon_code' => 'WELCOME20',
            'payment_method' => 'pay_at_salon',
        ]);

        $this->assertGreaterThan(0, $booking->discount_inr);

        // Cancel booking
        $bookingService->cancelBooking($booking, $customer, 'Changed plans');

        // Slot 10:30 should now be available again
        $slots = app(AvailabilityService::class)->getAvailableSlots($salon, $date, [$service->id], $worker->id);
        $this->assertContains('10:30', collect($slots)->pluck('time')->all());
    }

    public function test_expired_reservation_does_not_block_slot(): void
    {
        $salon = Salon::where('slug', 'atelier-lumiere-bandra')->first();
        $service = $salon->activeServices()->first();
        $worker = $salon->activeWorkers()->first();
        $date = now()->addDays(5)->toDateString();

        BookingReservation::create([
            'salon_id' => $salon->id,
            'worker_id' => $worker->id,
            'session_token' => 'expired_sess',
            'start_at' => "{$date} 11:00:00",
            'end_at' => "{$date} 11:45:00",
            'expires_at' => now()->subMinutes(5),
        ]);

        $slots = app(AvailabilityService::class)->getAvailableSlots($salon, $date, [$service->id], $worker->id);
        $this->assertContains('11:00', collect($slots)->pluck('time')->all());
    }
}
