<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        $admin = User::factory()->admin()->create();
        return $admin->createToken('api-token')->plainTextToken;
    }

    // ─────────────────── PUBLIC: CREATE ORDER ───────────────────

    public function test_anyone_can_create_order_with_active_products(): void
    {
        $product = Product::factory()->create([
            'price' => 50000,
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.customer_name', 'Budi')
            ->assertJsonPath('data.customer_email', 'budi@mail.com')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_price', '100000.00')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'customer_name',
                    'customer_email',
                    'status',
                    'total_price',
                    'items' => [
                        '*' => ['id', 'product_id', 'qty', 'price', 'subtotal'],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_email' => 'budi@mail.com',
            'total_price' => 100000,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'qty' => 2,
            'price' => 50000,
            'subtotal' => 100000,
        ]);
    }

    public function test_order_total_price_is_calculated_correctly(): void
    {
        $product1 = Product::factory()->create(['price' => 10000, 'status' => 'active']);
        $product2 = Product::factory()->create(['price' => 25000, 'status' => 'active']);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Siti',
            'customer_email' => 'siti@mail.com',
            'items' => [
                ['product_id' => $product1->id, 'qty' => 3], // 30000
                ['product_id' => $product2->id, 'qty' => 2], // 50000
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total_price', '80000.00');
    }

    public function test_price_snapshot_is_stored_not_live_price(): void
    {
        $product = Product::factory()->create(['price' => 50000, 'status' => 'active']);

        $this->postJson('/api/orders', [
            'customer_name' => 'Andi',
            'customer_email' => 'andi@mail.com',
            'items' => [
                ['product_id' => $product->id, 'qty' => 1],
            ],
        ]);

        // Update product price after order
        $product->update(['price' => 999999]);

        // The order item should still have the original price
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'price' => 50000,
        ]);
    }

    public function test_cannot_order_inactive_product(): void
    {
        $product = Product::factory()->create([
            'price' => 50000,
            'status' => 'inactive',
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items' => [
                ['product_id' => $product->id, 'qty' => 1],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_cannot_order_nonexistent_product(): void
    {
        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items' => [
                ['product_id' => 9999, 'qty' => 1],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_order_requires_customer_name(): void
    {
        $product = Product::factory()->create(['status' => 'active']);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'budi@mail.com',
            'items' => [
                ['product_id' => $product->id, 'qty' => 1],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['customer_name']]);
    }

    public function test_order_requires_valid_email(): void
    {
        $product = Product::factory()->create(['status' => 'active']);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'not-an-email',
            'items' => [
                ['product_id' => $product->id, 'qty' => 1],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['customer_email']]);
    }

    public function test_order_requires_at_least_one_item(): void
    {
        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['items']]);
    }

    public function test_order_item_qty_must_be_at_least_one(): void
    {
        $product = Product::factory()->create(['status' => 'active']);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items' => [
                ['product_id' => $product->id, 'qty' => 0],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    // ─────────────────── ADMIN: LIST & SHOW ORDERS ───────────────────

    public function test_admin_can_list_orders(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create(['status' => 'active', 'price' => 10000]);
        Order::factory()->has(\App\Models\OrderItem::factory()->state([
            'product_id' => $product->id,
            'price' => 10000,
            'subtotal' => 10000,
        ]), 'items')->count(3)->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'customer_name', 'customer_email', 'status', 'total_price'],
                ],
            ]);
    }

    public function test_admin_can_view_single_order(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create(['status' => 'active', 'price' => 10000]);
        $order = Order::factory()->has(\App\Models\OrderItem::factory()->state([
            'product_id' => $product->id,
            'price' => 10000,
            'subtotal' => 10000,
        ]), 'items')->create(['total_price' => 10000]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'customer_name',
                    'items' => ['*' => ['id', 'product_id', 'qty', 'price', 'subtotal']],
                ],
            ]);
    }

    public function test_unauthenticated_user_cannot_list_orders(): void
    {
        $response = $this->getJson('/api/orders');

        $response->assertStatus(401);
    }

    public function test_regular_user_cannot_list_orders(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $token = $user->createToken('api-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/orders');

        $response->assertStatus(403);
    }

    public function test_admin_gets_404_for_nonexistent_order(): void
    {
        $token = $this->adminToken();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/orders/999');

        $response->assertStatus(404);
    }
}
