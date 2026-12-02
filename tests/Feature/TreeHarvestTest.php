<?php

namespace Tests\Feature;

use App\Models\Seed;
use App\Models\Trees;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TreeHarvestTest extends TestCase
{
    use RefreshDatabase;

    // Crea un arbol de prueba con el estado indicado
    private function tree(User $user, string $status): Trees
    {
        $seed = Seed::firstOrCreate(['name' => 'Roble'], ['price' => 10]);

        return Trees::create([
            'user_id' => $user->id,
            'seed_id' => $seed->id,
            'level' => 10,
            'health' => 100,
            'progress' => 0,
            'status' => $status,
        ]);
    }

    // Cosecha un arbol maduro y acredita las monedas
    public function test_cosecha_un_arbol_maduro_y_acredita_monedas(): void
    {
        $user = User::factory()->create();
        $tree = $this->tree($user, 'MATURE');
        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/harvest")
            ->assertOk()
            ->assertJsonPath('reward', 10)
            ->assertJsonPath('tree.status', 'HARVESTED');

        $this->assertSame(10, $user->fresh()->coins);
        $this->assertNotNull($tree->fresh()->harvested_at);
    }

    // No permite cosechar dos veces el mismo arbol
    public function test_no_se_puede_cosechar_dos_veces(): void
    {
        $user = User::factory()->create();
        $tree = $this->tree($user, 'MATURE');
        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/harvest")->assertOk();
        $this->postJson("/api/trees/{$tree->id}/harvest")->assertStatus(409);

        $this->assertSame(10, $user->fresh()->coins);
    }

    // No permite cosechar un arbol activo ni muerto
    public function test_no_se_cosecha_un_arbol_activo_ni_muerto(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['ACTIVE', 'DEAD'] as $status) {
            $tree = $this->tree($user, $status);
            $this->postJson("/api/trees/{$tree->id}/harvest")->assertStatus(409);
        }

        $this->assertSame(0, $user->fresh()->coins);
    }

    // No permite cosechar el arbol de otra persona
    public function test_no_se_cosecha_un_arbol_ajeno(): void
    {
        $owner = User::factory()->create();
        $tree = $this->tree($owner, 'MATURE');
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/trees/{$tree->id}/harvest")->assertStatus(403);

        $this->assertSame('MATURE', $tree->fresh()->status);
    }

    // Exige autenticacion
    public function test_requiere_autenticacion(): void
    {
        $this->postJson('/api/trees/1/harvest')->assertStatus(401);
    }
}
