<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\SalonQrScan;
use App\Models\User;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrAndLocalizationAndSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_qr_scan_tracks_and_attributes_booking(): void
    {
        $salon = Salon::where('slug', 'atelier-lumiere-bandra')->first();
        $qr = $salon->qrCode;
        $service = $salon->activeServices()->first();
        $customer = User::where('email', 'customer@salonhub.in')->first();

        $initialScans = SalonQrScan::where('salon_id', $salon->id)->count();

        // Customer scans QR
        $this->get("/salon/{$salon->slug}?source=qr&qr={$qr->qr_code_code}")
            ->assertStatus(200);

        $this->assertEquals($initialScans + 1, SalonQrScan::where('salon_id', $salon->id)->count());

        // Customer logs in & completes booking
        $date = now()->addDays(6)->toDateString();
        $this->actingAs($customer)->post("/book/{$salon->slug}", [
            'booking_date' => $date,
            'start_time' => '11:00',
            'service_ids' => [$service->id],
            'payment_method' => 'pay_at_salon',
        ])->assertRedirect();

        $latestBooking = Booking::where('customer_id', $customer->id)->latest('id')->first();
        $this->assertEquals('qr', $latestBooking->booking_source);
        $this->assertEquals($qr->id, $latestBooking->qr_code_id);
    }

    public function test_hindi_and_english_localization_and_pdf_invoice(): void
    {
        $customer = User::where('email', 'customer@salonhub.in')->first();
        $booking = Booking::where('customer_id', $customer->id)->first();

        $this->actingAs($customer)
            ->post('/locale', ['locale' => 'hi'])
            ->assertRedirect();

        $this->assertEquals('hi', $customer->fresh()->locale);

        $this->actingAs($customer)
            ->get("/customer/bookings/{$booking->id}/invoice")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_combined_search_filters_and_api_work(): void
    {
        $this->getJson('/api/salons?city=Mumbai&min_rating=4&max_price=1000&sort=price_low')
            ->assertStatus(200)
            ->assertJsonFragment(['city' => 'Mumbai']);

        $this->get('/salons?salon_type=men&city=New+Delhi')
            ->assertStatus(200);
    }
}
