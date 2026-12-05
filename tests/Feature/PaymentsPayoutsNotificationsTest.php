<?php

namespace Tests\Feature;

use App\Models\Payout;
use App\Models\Refund;
use App\Models\Salon;
use App\Models\User;
use App\Models\VendorEarning;
use App\Notifications\BookingConfirmedNotification;
use App\Services\BookingService;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentsPayoutsNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_booking_dispatches_notification_and_cancellation_creates_refund(): void
    {
        Notification::fake();

        $salon = Salon::where('slug', 'atelier-lumiere-bandra')->first();
        $service = $salon->activeServices()->first();
        $customer = User::where('email', 'customer@salonhub.in')->first();
        $date = now()->addDays(7)->toDateString();

        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($customer, $salon, [
            'booking_date' => $date,
            'start_time' => '12:00',
            'service_ids' => [$service->id],
            'payment_method' => 'razorpay_full',
        ]);

        Notification::assertSentTo($customer, BookingConfirmedNotification::class);
        $this->assertEquals('paid', $booking->payment_status);

        $bookingService->cancelBooking($booking, $customer, 'Need to travel');

        $this->assertEquals('refunded', $booking->fresh()->payment_status);
        $this->assertDatabaseHas('refunds', [
            'booking_id' => $booking->id,
            'amount_inr' => $booking->paid_amount_inr,
            'status' => 'processed',
        ]);
    }

    public function test_admin_can_settle_vendor_payout(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $salon = Salon::where('slug', 'atelier-lumiere-bandra')->first();

        $availableBefore = VendorEarning::where('salon_id', $salon->id)
            ->where('status', 'available')
            ->sum('net_earning_inr');

        $this->assertGreaterThan(0, $availableBefore);

        $this->actingAs($admin)
            ->post("/admin/salons/{$salon->id}/payout")
            ->assertRedirect();

        $this->assertEquals(0, VendorEarning::where('salon_id', $salon->id)->where('status', 'available')->count());
        $this->assertDatabaseHas('payouts', [
            'salon_id' => $salon->id,
            'amount_inr' => $availableBefore,
            'status' => 'processed',
        ]);
    }
}
