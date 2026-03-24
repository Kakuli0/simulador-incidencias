<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\DB;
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

        DB::table('modos')->insert([
            'nombre' => 'Examen tipo test',
            'descripcion' => 'Examen tipo test',
            'dificultad' => 'facil',
            'prompt' => 'Examen tipo test',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Examen tipo desarrollo',
            'descripcion' => 'Examen tipo desarrollo',
            'dificultad' => 'facil',
            'prompt' => 'Examen tipo desarrollo',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Examen tipo mixto',
            'descripcion' => 'Examen tipo mixto',
            'dificultad' => 'facil',
            'prompt' => 'Examen tipo mixto',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Simulacro llamada IA (Voz)',
            'descripcion' => 'Simulacro llamada IA (Voz)',
            'dificultad' => 'facil',
            'prompt' => 'Simulacro llamada IA (Voz)',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Simulacro llamada IA (Texto)',
            'descripcion' => 'Simulacro llamada IA (Texto)',
            'dificultad' => 'facil',
            'prompt' => 'Simulacro llamada IA (Texto)',
            'created_at' => now(),
            'updated_at' => now()
        ]);


        //conversaciones de prueba de tecnico id 3
        DB::table('conversaciones')->insert([
            'usuario_id' => 3,
            'modo_id' => 1,
            'transcripcion' => 'conversacion grabada en la BD...',
            'nota' => 8,
            'observacion' => 'resuelto con exito',
            'created_at' => now(),
            'updated_at' => now()
        ]);
         DB::table('conversaciones')->insert([
            'usuario_id' => 3,
            'modo_id' => 2,
            'transcripcion' => 'lorem ipsum dolor sit amet consectetur adipiscing elit',
            'nota' => 7,
            'observacion' => 'resuelto con exito',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        //-------------------------
    }
}
