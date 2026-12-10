<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_generate_products(): void
    {
        $response = $this->postJson('/api/generate-products');

        $this->assertContains($response->status(), [401, 302, 403]);
    }

    public function test_generate_products_does_not_allow_get_requests(): void
    {
        $this->get('/api/generate-products')->assertMethodNotAllowed();
    }

    public function test_user_cannot_view_another_users_order(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $country = Country::create([
            'name' => 'United States',
            'code' => 'US',
        ]);
        $order = Order::create([
            'user_id' => $owner->id,
            'subtotal' => 100,
            'shipping' => 10,
            'grand_total' => 110,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => $owner->email,
            'phone' => '123456789',
            'country_id' => $country->id,
            'address' => 'Test address',
            'city' => 'Test city',
            'state' => 'Test state',
            'zip' => '12345',
        ]);

        $this->actingAs($user)
            ->get(route('front.orderDetail', ['id' => $order->id]))
            ->assertNotFound();
    }

    public function test_male_fashion_homepage_is_public(): void
    {
        $this->get('/male-fashion')->assertOk();
    }

    public function test_male_fashion_shop_is_public(): void
    {
        $this->get('/male-fashion/shop')->assertOk();
    }
}
