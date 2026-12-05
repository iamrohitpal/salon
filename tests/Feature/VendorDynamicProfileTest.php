<?php

namespace Tests\Feature;

use App\Models\Salon;
use App\Models\SalonImage;
use App\Models\User;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorDynamicProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_vendor_can_update_banner_logo_hours_and_gallery(): void
    {
        $vendor = User::where('email', 'vendor@salonhub.in')->first();
        $salon = Salon::where('owner_id', $vendor->id)->first();

        $this->actingAs($vendor)->post('/vendor/salon', [
            'name_en' => $salon->name_en,
            'name_hi' => $salon->name_hi,
            'salon_type' => 'unisex',
            'phone' => $salon->phone,
            'address_line' => $salon->address_line,
            'area' => $salon->area,
            'city' => $salon->city,
            'pin_code' => $salon->pin_code,
            'cover_image_url' => 'https://example.com/new-banner.jpg',
            'logo_url' => 'https://example.com/new-logo.jpg',
        ])->assertRedirect();

        $this->assertEquals('https://example.com/new-banner.jpg', $salon->fresh()->cover_image_url);
        $this->assertEquals('https://example.com/new-logo.jpg', $salon->fresh()->logo_url);

        // Gallery image
        $this->actingAs($vendor)->post('/vendor/gallery', [
            'image_url' => 'https://example.com/gallery-1.jpg',
            'caption_en' => 'VIP Suite',
            'caption_hi' => 'वीआईपी सुइट',
        ])->assertRedirect();

        $this->assertDatabaseHas('salon_images', [
            'salon_id' => $salon->id,
            'image_url' => 'https://example.com/gallery-1.jpg',
        ]);

        // Opening hours
        $hours = collect(range(0, 6))->map(fn ($d) => [
            'day_of_week' => $d,
            'open_time' => '10:00',
            'close_time' => '22:00',
            'is_closed' => $d === 1,
        ])->all();

        $this->actingAs($vendor)->put('/vendor/hours', ['hours' => $hours])->assertRedirect();
        $this->assertDatabaseHas('salon_hours', [
            'salon_id' => $salon->id,
            'day_of_week' => 1,
            'is_closed' => true,
        ]);
    }
}
