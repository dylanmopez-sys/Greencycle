<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private function createItem(): Item
    {
        return Item::create([
            'name' => 'Acelerador',
            'description' => 'Acelera el crecimiento',
            'price' => 20,
            'effect_type' => 'ACCELERATOR',
            'duration_minutes' => 120,
        ]);
    }

    public function test_successful_purchase(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['coins' => 50])->save();

        $item = $this->createItem();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/shop/purchases', [
            'item_id' => $item->id,
        ]);

        $response->assertStatus(201);

        $this->assertEquals(30, $user->fresh()->coins);

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        $this->assertDatabaseHas('purchases', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    public function test_insufficient_coins(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['coins' => 5])->save();

        $item = $this->createItem();

        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', [
            'item_id' => $item->id,
        ])->assertStatus(409);

        $this->assertEquals(5, $user->fresh()->coins);

        $this->assertDatabaseMissing('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    public function test_cannot_purchase_twice_without_coins(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['coins' => 20])->save();

        $item = $this->createItem();

        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', [
            'item_id' => $item->id,
        ])->assertStatus(201);

        $this->postJson('/api/shop/purchases', [
            'item_id' => $item->id,
        ])->assertStatus(409);

        $this->assertEquals(0, $user->fresh()->coins);

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_unauthenticated_purchase(): void
    {
        $item = $this->createItem();

        $this->postJson('/api/shop/purchases', [
            'item_id' => $item->id,
        ])->assertStatus(401);
    }

    public function test_invalid_item(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/shop/purchases', [
            'item_id' => 99999,
        ])->assertStatus(422);
    }
}
