<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Modo;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        //Roles
        Role::create(['nombre' => 'Jefe Técnico']);
        Role::create(['nombre' => 'Técnico']);

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Jefe Técnico',
            'email' => 'jefeTecnico@example.com',
            'password' => 'jefetecnico123',
            'rol_id' => 1
        ]);

        User::factory()->create([
            'name' => 'Técnico',
            'email' => 'tecnico@example.com',
            'password' => 'tecnico123',
            'rol_id' => 2
        ]);

        //Modos
        Modo::create(['nombre' => 'Voz', 'descripcion' => 'Conversación por voz', 'dificultad' => 'fácil', 'prompt' => 'Eres un técnico de PTV Telecom. Simula una conversación con un cliente que tiene problemas con su servicio de internet.']);
        Modo::create(['nombre' => 'Texto', 'descripcion' => 'Conversación por texto', 'dificultad' => 'fácil', 'prompt' => 'Eres un técnico de PTV Telecom. Simula una conversación con un cliente que tiene problemas con su servicio de internet.']);
    }
}