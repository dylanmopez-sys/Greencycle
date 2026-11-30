<?php

namespace Database\Seeders;

use App\Models\Seed;
use App\Models\Trees;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $demo = User::updateOrCreate(
            ['email' => 'demo@greencycle.test'],
            ['name' => 'Demo', 'password' => 'password'] // el cast "hashed" la cifra
        );
        $demo->forceFill(['coins' => 100])->save();

        $pobre = User::updateOrCreate(
            ['email' => 'pobre@greencycle.test'],
            ['name' => 'Sin monedas', 'password' => 'password']
        );
        $pobre->forceFill(['coins' => 0])->save();

        $seed = Seed::first();

        if ($seed && $demo->trees()->doesntExist()) {
            foreach ([
                ['status' => 'ACTIVE', 'health' => 80, 'level' => 2],
                ['status' => 'DEAD', 'health' => 0, 'level' => 1],
                ['status' => 'MATURE', 'health' => 100, 'level' => 10],
            ] as $t) {
                Trees::create($t + ['user_id' => $demo->id, 'seed_id' => $seed->id, 'progress' => 0]);
            }
        }
    }
}
