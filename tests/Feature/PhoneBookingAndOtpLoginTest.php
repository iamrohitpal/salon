<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\User;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneBookingAndOtpLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_guest_customer_can_book_with_phone_only_and_later_login_via_otp(): void
    {
        $salon = Salon::where('slug', 'atelier-lumiere-bandra')->first();
        $service = $salon->activeServices()->first();
        $date = now()->addDays(8)->toDateString();

        // 1. Guest visits checkout without logging in
        $this->get("/book/{$salon->slug}")->assertStatus(200);

        // 2. Guest books with only phone number & name
        $response = $this->post("/book/{$salon->slug}", [
            'booking_date' => $date,
            'start_time' => '11:30',
            'service_ids' => [$service->id],
            'payment_method' => 'pay_at_salon',
            'customer_phone' => '9876543210',
            'customer_name' => 'Aarti Mehta',
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $response->assertRedirect("/booking/{$booking->booking_code}/confirmation");
        $this->assertAuthenticated();

        $customer = User::where('phone', '+919876543210')->first();
        $this->assertNotNull($customer);
        $this->assertEquals($customer->id, $booking->customer_id);

        // 3. Customer logs out
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        // 4. Customer requests OTP for their phone number
        $otpResponse = $this->postJson('/auth/otp/send', ['phone' => '9876543210'])
            ->assertStatus(200)
            ->assertJsonStructure(['phone', 'expires_in', 'demo_otp']);

        $otp = $otpResponse->json('demo_otp');

        // 5. Wrong OTP is rejected
        $this->post('/auth/otp/verify', [
            'phone' => '9876543210',
            'otp' => '000000',
        ])->assertSessionHasErrors('otp');
        $this->assertGuest();

        // 6. Valid OTP logs in the exact same customer and opens Customer Dashboard
        $this->post('/auth/otp/verify', [
            'phone' => '9876543210',
            'otp' => $otp,
        ])->assertRedirect('/customer/dashboard');

        $this->assertAuthenticatedAs($customer);
    }
}
