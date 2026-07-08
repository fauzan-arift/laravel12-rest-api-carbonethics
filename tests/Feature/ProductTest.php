<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        $admin = User::factory()->admin()->create();
        return $admin->createToken('api-token')->plainTextToken;
    }

    private function userToken(): string
    {
        $user = User::factory()->create(['role' => 'user']);
        return $user->createToken('api-token')->plainTextToken;
    }

    // ─────────────────── PUBLIC ENDPOINTS ───────────────────

    public function test_anyone_can_list_products(): void
    {
        Product::factory(3)->create();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'price', 'status'],
                ],
            ]);
    }

    public function test_anyone_can_view_single_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', $product->name);
    }

    public function test_returns_404_for_nonexistent_product(): void
    {
        $response = $this->getJson('/api/products/999');

        $response->assertStatus(404);
    }

    // ─────────────────── ADMIN: CREATE ───────────────────

    public function test_admin_can_create_product(): void
    {
        $token = $this->adminToken();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/products', [
                'name' => 'Test Product',
                'description' => 'A test product',
                'price' => 99000,
                'status' => 'active',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Test Product')
            ->assertJsonPath('data.price', '99000.00');

        $this->assertDatabaseHas('products', ['name' => 'Test Product']);
    }

    public function test_create_product_requires_name(): void
    {
        $token = $this->adminToken();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/products', [
                'price' => 99000,
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['name']]);
    }

    public function test_create_product_requires_valid_price(): void
    {
        $token = $this->adminToken();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/products', [
                'name' => 'Bad Product',
                'price' => -100,
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['price']]);
    }

    public function test_create_product_requires_valid_status(): void
    {
        $token = $this->adminToken();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/products', [
                'name' => 'Bad Product',
                'price' => 10000,
                'status' => 'invalid-status',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['status']]);
    }

    public function test_regular_user_cannot_create_product(): void
    {
        $token = $this->userToken();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/products', [
                'name' => 'Test Product',
                'price' => 99000,
            ]);

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_create_product(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'price' => 99000,
        ]);

        $response->assertStatus(401);
    }

    // ─────────────────── ADMIN: UPDATE ───────────────────

    public function test_admin_can_update_product(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create(['name' => 'Old Name', 'price' => 50000]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson("/api/products/{$product->id}", [
                'name' => 'New Name',
                'price' => 75000,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'New Name');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'New Name']);
    }

    public function test_regular_user_cannot_update_product(): void
    {
        $token = $this->userToken();
        $product = Product::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson("/api/products/{$product->id}", ['name' => 'Hacked']);

        $response->assertStatus(403);
    }

    // ─────────────────── ADMIN: DELETE ───────────────────

    public function test_admin_can_delete_product(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.message', 'Product deleted successfully.');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_regular_user_cannot_delete_product(): void
    {
        $token = $this->userToken();
        $product = Product::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(403);
    }
}
