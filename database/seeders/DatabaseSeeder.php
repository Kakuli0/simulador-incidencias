<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'admin123',
            'rol' => 'admin'
        ]);
        
        User::factory()->create([
            'name' => 'Jefe Técnico',
            'email' => 'jefeTecnico@example.com',
            'password' => 'jefetecnico123',
            'rol' => 'jefe_tecnico'
        ]);

        User::factory()->create([
            'name' => 'Técnico',
            'email' => 'tecnico@example.com',
            'password' => 'tecnico123',
            'rol' => 'tecnico'
        ]);
    }
}
