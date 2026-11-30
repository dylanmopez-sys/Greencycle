<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        // Precios y duraciones son placeholders: confírmalos con tu equipo/enunciado.
        $items = [
            ['name' => 'Acelerador', 'description' => 'Acelera el progreso del árbol durante un tiempo.',
                'price' => 20, 'effect_type' => 'ACCELERATOR', 'duration_minutes' => 120],
            ['name' => 'Riego', 'description' => 'Riega el árbol automáticamente durante un tiempo.',
                'price' => 15, 'effect_type' => 'AUTO_WATER', 'duration_minutes' => 180],
            ['name' => 'Semilla especial', 'description' => 'Mejora la recompensa de la próxima cosecha.',
                'price' => 30, 'effect_type' => 'SPECIAL_SEED', 'duration_minutes' => null],
        ];

        foreach ($items as $item) {
            Item::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}
