<?php

namespace Tests\Feature;

use App\Models\ActiveEffect;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Seed;
use App\Models\Trees;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EffectsTest extends TestCase
{
    use RefreshDatabase;

    // Crea un item del tipo indicado
    private function item(string $type, ?int $minutes = null): Item
    {
        return Item::create([
            'name' => $type,
            'description' => 'Item de prueba',
            'price' => 5,
            'effect_type' => $type,
            'duration_minutes' => $minutes,
        ]);
    }

    // Crea un arbol de prueba para el usuario
    private function tree(User $user, array $attrs = []): Trees
    {
        $seed = Seed::firstOrCreate(['name' => 'Roble'], ['price' => 10]);

        return Trees::create($attrs + [
            'user_id' => $user->id,
            'seed_id' => $seed->id,
            'level' => 0,
            'health' => 80,
            'progress' => 0,
            'status' => 'ACTIVE',
        ]);
    }

    // Deja unidades de un item en el inventario del usuario
    private function give(User $user, Item $item, int $quantity = 1): void
    {
        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => $quantity,
        ]);
    }

    // El acelerador baja el cooldown de los cuidados futuros a 30 minutos
    public function test_acelerador_reduce_el_cooldown_de_los_cuidados_futuros(): void
    {
        $user = User::factory()->create();
        $item = $this->item('ACCELERATOR', 120);
        $tree = $this->tree($user);
        $this->give($user, $item);
        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", ['tree_id' => $tree->id])->assertOk();
        $this->assertDatabaseHas('active_effects', [
            'tree_id' => $tree->id,
            'effect_type' => 'ACCELERATOR',
        ]);

        $this->postJson("/api/trees/{$tree->id}/care")->assertOk();

        $next = $tree->fresh()->next_care_at;
        $this->assertTrue($next->greaterThan(now()->addMinutes(29)));
        $this->assertTrue($next->lessThanOrEqualTo(now()->addMinutes(30)->addSeconds(5)));
    }

    // El acelerador no modifica un cooldown que ya esta en curso
    public function test_acelerador_no_modifica_un_cooldown_en_curso(): void
    {
        $user = User::factory()->create();
        $item = $this->item('ACCELERATOR', 120);
        $future = now()->addMinutes(50)->startOfSecond();
        $tree = $this->tree($user, ['next_care_at' => $future]);
        $this->give($user, $item);
        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", ['tree_id' => $tree->id])->assertOk();

        $this->assertSame($future->timestamp, $tree->fresh()->next_care_at->timestamp);
    }

    // No se puede activar dos veces el mismo efecto y no se consume la unidad
    public function test_no_se_puede_activar_dos_veces_el_mismo_efecto(): void
    {
        $user = User::factory()->create();
        $item = $this->item('ACCELERATOR', 120);
        $tree = $this->tree($user);
        $this->give($user, $item, 2);
        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", ['tree_id' => $tree->id])->assertOk();
        $this->postJson("/api/inventory/{$item->id}/use", ['tree_id' => $tree->id])->assertStatus(409);

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);
        $this->assertSame(1, ActiveEffect::where('tree_id', $tree->id)->count());
    }

    // Un efecto vencido ya no cambia el cooldown
    public function test_efecto_vencido_no_se_aplica(): void
    {
        $user = User::factory()->create();
        $item = $this->item('ACCELERATOR', 120);
        $tree = $this->tree($user);
        ActiveEffect::create([
            'user_id' => $user->id,
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'effect_type' => 'ACCELERATOR',
            'started_at' => now()->subHours(3),
            'expires_at' => now()->subHour(),
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/care")->assertOk();

        $this->assertTrue($tree->fresh()->next_care_at->greaterThan(now()->addMinutes(59)));
    }

    // El riego se registra con la duracion definida por el servidor
    public function test_riego_se_activa_con_la_duracion_del_item(): void
    {
        $user = User::factory()->create();
        $item = $this->item('AUTO_WATER', 360);
        $tree = $this->tree($user);
        $this->give($user, $item);
        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", ['tree_id' => $tree->id])->assertOk();

        $effect = ActiveEffect::where('tree_id', $tree->id)->first();
        $this->assertSame('AUTO_WATER', $effect->effect_type);
        $this->assertTrue($effect->expires_at->greaterThan(now()->addMinutes(359)));
    }

    // La semilla especial pide 3 cuidados por nivel
    public function test_semilla_especial_pide_3_cuidados_por_nivel(): void
    {
        $user = User::factory()->create();
        $item = $this->item('SPECIAL_SEED');
        $tree = $this->tree($user);
        $this->give($user, $item);
        Sanctum::actingAs($user);

        $this->postJson("/api/inventory/{$item->id}/use", ['tree_id' => $tree->id])->assertOk();

        $this->postJson("/api/trees/{$tree->id}/care")->assertOk();
        $this->travel(61)->minutes();
        $this->postJson("/api/trees/{$tree->id}/care")->assertOk();
        $this->travel(61)->minutes();
        $this->postJson("/api/trees/{$tree->id}/care")->assertOk();

        $tree = $tree->fresh();
        $this->assertSame(1, $tree->level);
        $this->assertSame(0, $tree->progress);
    }

    // La semilla especial entrega 7 monedas al cosechar
    public function test_semilla_especial_paga_7_monedas_al_cosechar(): void
    {
        $user = User::factory()->create();
        $item = $this->item('SPECIAL_SEED');
        $tree = $this->tree($user, ['level' => 10, 'health' => 100, 'status' => 'MATURE']);
        ActiveEffect::create([
            'user_id' => $user->id,
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'effect_type' => 'SPECIAL_SEED',
            'started_at' => now(),
            'expires_at' => now()->addYears(10),
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/trees/{$tree->id}/harvest")
            ->assertOk()
            ->assertJsonPath('reward', 7);

        $this->assertSame(7, $user->fresh()->coins);
    }

    // El comando cuida solo cuando termino el cooldown y es idempotente
    public function test_riego_automatico_respeta_el_cooldown(): void
    {
        $user = User::factory()->create();
        $item = $this->item('AUTO_WATER', 360);
        $tree = $this->tree($user);
        ActiveEffect::create([
            'user_id' => $user->id,
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'effect_type' => 'AUTO_WATER',
            'started_at' => now(),
            'expires_at' => now()->addMinutes(360),
        ]);

        $this->artisan('trees:auto-water')->assertExitCode(0);
        $this->assertSame(1, $tree->fresh()->progress);

        $this->artisan('trees:auto-water')->assertExitCode(0);
        $this->assertSame(1, $tree->fresh()->progress);

        $this->travel(61)->minutes();
        $this->artisan('trees:auto-water')->assertExitCode(0);
        $this->assertSame(2, $tree->fresh()->progress);
    }

    // El comando ignora los riegos vencidos
    public function test_riego_automatico_ignora_efectos_vencidos(): void
    {
        $user = User::factory()->create();
        $item = $this->item('AUTO_WATER', 360);
        $tree = $this->tree($user);
        ActiveEffect::create([
            'user_id' => $user->id,
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'effect_type' => 'AUTO_WATER',
            'started_at' => now()->subHours(7),
            'expires_at' => now()->subHour(),
        ]);

        $this->artisan('trees:auto-water')->assertExitCode(0);

        $this->assertSame(0, $tree->fresh()->progress);
    }
}
