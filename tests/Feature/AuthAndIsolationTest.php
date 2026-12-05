<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\User;
use Database\Seeders\SalonHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonHubSeeder::class);
    }

    public function test_customer_can_register_and_login(): void
    {
        $response = $this->post('/register', [
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'phone' => '+91 98200 12345',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'customer',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'priya@example.com', 'role' => 'customer']);
    }

    public function test_role_based_access_control_enforced(): void
    {
        $customer = User::where('role', 'customer')->first();
        $vendor = User::where('role', 'vendor')->first();

        $this->actingAs($customer)->get('/vendor/dashboard')->assertStatus(403);
        $this->actingAs($customer)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($vendor)->get('/admin/dashboard')->assertStatus(403);
    }

    public function test_vendor_cannot_modify_another_vendors_service_or_booking(): void
    {
        $vendorA = User::where('email', 'vendor@salonhub.in')->first();
        $vendorB = User::where('email', 'vikram@royalheritage.in')->first();

        $salonB = Salon::where('owner_id', $vendorB->id)->first();
        $serviceB = SalonService::where('salon_id', $salonB->id)->first();
        $bookingB = Booking::where('salon_id', $salonB->id)->first();

        // Vendor A tries to delete Vendor B's service
        $this->actingAs($vendorA)
            ->delete("/vendor/services/{$serviceB->id}")
            ->assertStatus(403);

        // Vendor A tries to update Vendor B's booking status
        $this->actingAs($vendorA)
            ->post("/vendor/bookings/{$bookingB->id}/status", ['status' => 'completed'])
            ->assertStatus(403);
    }

    public function test_customer_cannot_cancel_another_customers_booking(): void
    {
        $customer1 = User::where('email', 'customer@salonhub.in')->first();
        $customer2 = User::where('email', 'rohan@salonhub.in')->first();

        $bookingOfCustomer2 = Booking::where('customer_id', $customer2->id)->first();

        $this->actingAs($customer1)
            ->post("/customer/bookings/{$bookingOfCustomer2->id}/cancel")
            ->assertStatus(403);
    }
}
