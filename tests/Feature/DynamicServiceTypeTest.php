<?php

namespace Tests\Feature;

use App\Models\SalonService;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicServiceTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_super_admin_manages_dynamic_service_categories_and_vendor_uses_them(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $vendor = User::where('email', 'vendor@salonhub.in')->first();

        // 1. Super Admin creates a new dynamic Service Type / Category
        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name_en' => 'Home Visit Styling',
                'name_hi' => 'होम विजिट स्टाइलिंग',
            ])
            ->assertRedirect();

        $category = ServiceCategory::where('slug', 'home-visit-styling')->first();
        $this->assertNotNull($category);
        $this->assertTrue($category->is_active);

        // 2. Vendor creates a service using this dynamic category
        $this->actingAs($vendor)
            ->post('/vendor/services', [
                'category_id' => $category->id,
                'name_en' => 'At-Home Bridal Draping',
                'name_hi' => 'होम ब्राइडल ड्रेपिंग',
                'price_inr' => 2500,
                'duration_minutes' => 60,
            ])
            ->assertRedirect();

        $service = SalonService::where('name_en', 'At-Home Bridal Draping')->first();
        $this->assertNotNull($service);
        $this->assertEquals($category->id, $service->category_id);

        // 3. Super Admin toggles & updates it
        $this->actingAs($admin)->post("/admin/categories/{$category->id}/toggle")->assertRedirect();
        $this->assertFalse($category->fresh()->is_active);
    }
}
