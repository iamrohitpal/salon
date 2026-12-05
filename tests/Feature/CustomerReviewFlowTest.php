<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\User;
use App\Notifications\BookingCompletedReviewRequestNotification;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_completing_booking_requests_review_and_updates_ratings(): void
    {
        Notification::fake();

        $vendor = User::where('email', 'vendor@salonhub.in')->first();
        $salon = Salon::where('owner_id', $vendor->id)->first();
        $customer = User::where('email', 'customer@salonhub.in')->first();

        $upcoming = Booking::where('salon_id', $salon->id)
            ->where('customer_id', $customer->id)
            ->where('status', 'confirmed')
            ->first();

        $this->assertNotNull($upcoming);

        // Cannot review before booking is completed
        $this->actingAs($customer)
            ->post("/customer/bookings/{$upcoming->id}/review", [
                'salon_rating' => 5,
                'worker_rating' => 5,
                'comment' => 'Too early',
            ])
            ->assertSessionHasErrors('review');

        // Vendor marks booking completed
        $this->actingAs($vendor)
            ->post("/vendor/bookings/{$upcoming->id}/status", ['status' => 'completed'])
            ->assertRedirect();

        Notification::assertSentTo($customer, BookingCompletedReviewRequestNotification::class);

        // Customer submits review after completion
        $this->actingAs($customer)
            ->post("/customer/bookings/{$upcoming->id}/review", [
                'salon_rating' => 4,
                'worker_rating' => 5,
                'comment' => 'Great haircut and punctual service!',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $upcoming->id,
            'customer_id' => $customer->id,
            'salon_id' => $salon->id,
            'salon_rating' => 4,
            'worker_rating' => 5,
        ]);

        // Salon total_reviews incremented from 1 to 2 and avg_rating recalculated (5 and 4 => 4.5)
        $salon->refresh();
        $this->assertEquals(2, $salon->total_reviews);
        $this->assertEquals(4.5, $salon->avg_rating);

        // Duplicate review on the same booking is rejected
        $this->actingAs($customer)
            ->post("/customer/bookings/{$upcoming->id}/review", [
                'salon_rating' => 5,
                'comment' => 'Duplicate attempt',
            ])
            ->assertSessionHasErrors('review');
    }
}
