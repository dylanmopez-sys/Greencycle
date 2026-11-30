<?php

namespace Database\Seeders;

use App\Models\Seed;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Roble' => 10,
            'Pino' => 15,
            'Cedro' => 20,
        ] as $name => $price) {
            Seed::updateOrCreate(
                ['name' => $name],
                ['price' => $price]
            );
        }

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
            ]
        );

        $this->call([
            ItemSeeder::class,
            DemoUserSeeder::class,
        ]);
    }
}
