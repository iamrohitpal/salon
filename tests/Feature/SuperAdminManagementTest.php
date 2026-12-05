<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Worker;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_super_admin_can_manage_all_platform_data(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $vendor = User::where('role', 'vendor')->first();
        $category = ServiceCategory::first();

        // 1. Create Salon + Auto QR
        $this->actingAs($admin)->post('/admin/salons', [
            'owner_id' => $vendor->id,
            'name_en' => 'Admin Created Salon',
            'name_hi' => 'एडमिन सैलून',
            'salon_type' => 'unisex',
            'phone' => '+91 98200 99999',
            'address_line' => 'MG Road',
            'area' => 'Camp',
            'city' => 'Pune',
            'pin_code' => '411001',
            'commission_rate_pct' => 12,
            'status' => 'active',
            'is_verified' => true,
        ])->assertRedirect();

        $salon = Salon::where('name_en', 'Admin Created Salon')->first();
        $this->assertNotNull($salon);
        $this->assertNotNull($salon->qrCode);

        // 2. Edit Salon
        $this->actingAs($admin)->put("/admin/salons/{$salon->id}", [
            'name_en' => 'Admin Updated Salon',
            'name_hi' => 'एडमिन अपडेटेड सैलून',
            'salon_type' => 'spa',
            'phone' => '+91 98200 99999',
            'address_line' => 'MG Road',
            'area' => 'Koregaon Park',
            'city' => 'Pune',
            'pin_code' => '411001',
            'commission_rate_pct' => 9.5,
            'status' => 'active',
            'is_verified' => true,
            'is_featured' => true,
        ])->assertRedirect();
        $this->assertEquals('Koregaon Park', $salon->fresh()->area);

        // 3. Add Service & Worker to Salon
        $this->actingAs($admin)->post('/admin/services', [
            'salon_id' => $salon->id,
            'category_id' => $category->id,
            'name_en' => 'Admin Spa Ritual',
            'name_hi' => 'एडमिन स्पा',
            'price_inr' => 1500,
            'duration_minutes' => 60,
        ])->assertRedirect();
        $service = SalonService::where('salon_id', $salon->id)->first();
        $this->assertNotNull($service);

        $this->actingAs($admin)->post('/admin/workers', [
            'salon_id' => $salon->id,
            'name' => 'Kiran Rao',
            'designation_en' => 'Spa Director',
            'designation_hi' => 'स्पा डायरेक्टर',
            'experience_years' => 7,
        ])->assertRedirect();
        $worker = Worker::where('salon_id', $salon->id)->first();
        $this->assertNotNull($worker);

        // 4. Create & Delete User
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Vendor',
            'email' => 'newvendor@salonhub.in',
            'role' => 'vendor',
            'password' => 'password123',
        ])->assertRedirect();
        $newUser = User::where('email', 'newvendor@salonhub.in')->first();
        $this->assertNotNull($newUser);
        $this->actingAs($admin)->delete("/admin/users/{$newUser->id}")->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $newUser->id]);

        // 5. Master Data: City, Coupon, FAQ
        $this->actingAs($admin)->post('/admin/cities', [
            'name_en' => 'Surat',
            'name_hi' => 'सूरत',
        ])->assertRedirect();
        $this->assertDatabaseHas('cities', ['name_en' => 'Surat']);

        $this->actingAs($admin)->post('/admin/coupons', [
            'code' => 'ADMIN50',
            'title_en' => 'Admin Special',
            'title_hi' => 'एडमिन स्पेशल',
            'discount_type' => 'fixed',
            'discount_value' => 50,
            'min_order_inr' => 200,
        ])->assertRedirect();
        $coupon = Coupon::where('code', 'ADMIN50')->first();
        $this->assertNotNull($coupon);

        // 6. Update Booking Status
        $booking = Booking::first();
        $this->actingAs($admin)->post("/admin/bookings/{$booking->id}/status", [
            'status' => 'completed',
        ])->assertRedirect();
        $this->assertEquals('completed', $booking->fresh()->status);

        // 7. Delete Service, Worker, Salon
        $this->actingAs($admin)->delete("/admin/services/{$service->id}")->assertRedirect();
        $this->actingAs($admin)->delete("/admin/workers/{$worker->id}")->assertRedirect();
        $this->actingAs($admin)->delete("/admin/salons/{$salon->id}")->assertRedirect();
        $this->assertSoftDeleted('salons', ['id' => $salon->id]);
    }
}
