<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\Seed;
use App\Models\Trees;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryTest extends TestCase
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

    private function createTree(User $user, string $status = 'ACTIVE'): Trees
    {
        $seed = Seed::create([
            'name' => 'Roble',
            'price' => 10,
        ]);

        return Trees::create([
            'user_id' => $user->id,
            'seed_id' => $seed->id,
            'level' => 2,
            'health' => 80,
            'progress' => 0,
            'status' => $status,
        ]);
    }

    public function test_successful_item_use(): void
    {
        $user = User::factory()->create();
        $item = $this->createItem();
        $tree = $this->createTree($user);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", [
            'tree_id' => $tree->id,
        ])->assertSuccessful();

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_cannot_use_item_without_quantity(): void
    {
        $user = User::factory()->create();
        $item = $this->createItem();
        $tree = $this->createTree($user);

        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", [
            'tree_id' => $tree->id,
        ])->assertStatus(409);
    }

    public function test_cannot_use_item_on_another_users_tree(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $item = $this->createItem();
        $tree = $this->createTree($otherUser);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", [
            'tree_id' => $tree->id,
        ])->assertStatus(403);

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_cannot_use_item_on_dead_tree(): void
    {
        $user = User::factory()->create();
        $item = $this->createItem();
        $tree = $this->createTree($user, 'DEAD');

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", [
            'tree_id' => $tree->id,
        ])->assertStatus(409);

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_unauthenticated_inventory(): void
    {
        $this->getJson('/api/inventory')
            ->assertStatus(401);
    }
}
