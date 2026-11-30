<?php

namespace Tests\Feature;

use App\Models\Seed;
use App\Models\Trees;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TreeCareEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private function createTree(
        User $user,
        string $status,
        int $health,
        int $level = 2
    ): Trees {
        $seed = Seed::create([
            'name' => 'Roble',
            'price' => 10,
        ]);

        return Trees::create([
            'user_id' => $user->id,
            'seed_id' => $seed->id,
            'level' => $level,
            'health' => $health,
            'progress' => 0,
            'status' => $status,
        ]);
    }

    public function test_cannot_care_for_dead_tree(): void
    {
        $user = User::factory()->create();
        $tree = $this->createTree($user, 'DEAD', 0);

        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")
            ->assertStatus(409);

        $this->assertEquals(0, $tree->fresh()->health);
    }

    public function test_cannot_care_for_mature_tree(): void
    {
        $user = User::factory()->create();
        $tree = $this->createTree($user, 'MATURE', 100, 10);

        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")
            ->assertStatus(409);
    }

    public function test_health_cannot_exceed_100(): void
    {
        $user = User::factory()->create();
        $tree = $this->createTree($user, 'ACTIVE', 95);

        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")
            ->assertSuccessful();

        $this->assertLessThanOrEqual(
            100,
            $tree->fresh()->health
        );
    }

    public function test_full_health_remains_at_100(): void
    {
        $user = User::factory()->create();
        $tree = $this->createTree($user, 'ACTIVE', 100);

        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")
            ->assertSuccessful();

        $this->assertEquals(100, $tree->fresh()->health);
    }
}
