<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    // Catalogo de la tienda segun el enunciado del proyecto
    public function run(): void
    {
        $items = [
            [
                'name' => 'Acelerador',
                'description' => 'Reduce a 30 minutos el cooldown de los cuidados manuales futuros durante 2 horas.',
                'price' => 5,
                'effect_type' => 'ACCELERATOR',
                'duration_minutes' => 120,
            ],
            [
                'name' => 'Riego',
                'description' => 'Aplica cuidados automáticos al árbol durante 6 horas, respetando el cooldown.',
                'price' => 8,
                'effect_type' => 'AUTO_WATER',
                'duration_minutes' => 360,
            ],
            [
                'name' => 'Semilla especial',
                'description' => 'El árbol necesita 3 cuidados por nivel en lugar de 5 y entrega 7 monedas al cosecharse.',
                'price' => 15,
                'effect_type' => 'SPECIAL_SEED',
                'duration_minutes' => null,
            ],
        ];

        foreach ($items as $item) {
            Item::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}
