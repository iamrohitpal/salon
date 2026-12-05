<?php

namespace Tests\Feature;

use App\Models\GoogleReview;
use App\Models\Salon;
use App\Models\User;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleMapsReviewsSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_vendor_and_admin_can_sync_google_maps_reviews(): void
    {
        Config::set('services.google_maps.api_key', 'test_google_key');

        Http::fake([
            'https://maps.googleapis.com/maps/api/place/findplacefromtext/*' => Http::response([
                'status' => 'OK',
                'candidates' => [['place_id' => 'ChIJ_TEST_PLACE_123']],
            ], 200),
            'https://maps.googleapis.com/maps/api/place/details/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'name' => 'Atelier Lumière Salon',
                    'rating' => 4.9,
                    'user_ratings_total' => 240,
                    'reviews' => [
                        [
                            'author_name' => 'Simran Kaur',
                            'profile_photo_url' => 'https://example.com/p1.jpg',
                            'rating' => 5,
                            'text' => 'Best keratin spa in Bandra West!',
                            'relative_time_description' => 'a week ago',
                            'time' => 1732000000,
                        ],
                        [
                            'author_name' => 'Devansh Mehta',
                            'rating' => 4,
                            'text' => 'Great ambiance and polite staff.',
                            'relative_time_description' => '2 weeks ago',
                            'time' => 1731500000,
                        ],
                    ],
                ],
            ], 200),
        ]);

        $vendor = User::where('email', 'vendor@salonhub.in')->first();
        $salon = Salon::where('owner_id', $vendor->id)->first();

        // Vendor syncs Google Maps reviews
        $this->actingAs($vendor)
            ->post('/vendor/google-reviews/sync')
            ->assertRedirect();

        $this->assertEquals('ChIJ_TEST_PLACE_123', $salon->fresh()->google_place_id);
        $this->assertEquals(2, GoogleReview::where('salon_id', $salon->id)->count());

        // Re-sync by Super Admin should deduplicate (still 2 rows)
        $admin = User::where('role', 'super_admin')->first();
        $this->actingAs($admin)
            ->post("/admin/salons/{$salon->id}/sync-google-reviews")
            ->assertRedirect();

        $this->assertEquals(2, GoogleReview::where('salon_id', $salon->id)->count());
        $this->assertDatabaseHas('google_reviews', [
            'salon_id' => $salon->id,
            'author_name' => 'Simran Kaur',
            'rating' => 5,
        ]);

        // Public salon profile loads cleanly with synced Google reviews
        $this->get("/salon/{$salon->slug}")->assertStatus(200);
    }
}
