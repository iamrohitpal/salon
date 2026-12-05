<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorImpersonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_super_admin_can_login_as_vendor_and_return_to_admin(): void
    {
        $admin = User::where('role', 'super_admin')->first();
        $vendor = User::where('email', 'vendor@salonhub.in')->first();
        $customer = User::where('role', 'customer')->first();

        // Non-admin cannot impersonate
        $this->actingAs($customer)
            ->post("/admin/users/{$vendor->id}/impersonate")
            ->assertStatus(403);

        // Super Admin logs in as Vendor
        $this->actingAs($admin)
            ->post("/admin/users/{$vendor->id}/impersonate")
            ->assertRedirect('/vendor/dashboard');

        $this->assertAuthenticatedAs($vendor);
        $this->assertEquals($admin->id, session('impersonator_admin_id'));

        // Vendor dashboard works while impersonating
        $this->get('/vendor/dashboard')->assertStatus(200);

        // Return to Super Admin
        $this->post('/impersonate/leave')->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertNull(session('impersonator_admin_id'));
    }
}
