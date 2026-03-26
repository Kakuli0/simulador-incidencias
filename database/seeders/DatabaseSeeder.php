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
     * Datos Iniciales de la Aplicación
     */


    //Roles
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

        //Modos de simulacro
        DB::table('modos')->insert([
            'nombre' => 'Examen tipo test',
            'descripcion' => 'Examen tipo test',
            'dificultad' => 'facil',
            'tipo' => 'texto',
            'prompt' => 'Examen tipo test',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Examen tipo desarrollo',
            'descripcion' => 'Examen tipo desarrollo',
            'dificultad' => 'facil',
            'tipo' => 'texto',
            'prompt' => 'Examen tipo desarrollo',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Examen tipo mixto',
            'descripcion' => 'Examen tipo mixto',
            'dificultad' => 'facil',
            'tipo' => 'texto',
            'prompt' => 'Examen tipo mixto',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Simulacro llamada IA (Voz)',
            'descripcion' => 'Simulacro llamada IA (Voz)',
            'dificultad' => 'facil',
            'tipo' => 'voz',
            'prompt' => 'Simulacro llamada IA (Voz)',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Simulacro llamada IA (Texto)',
            'descripcion' => 'Simulacro llamada IA (Texto)',
            'dificultad' => 'facil',
            'tipo' => 'texto',
            'prompt' => 'Simulacro llamada IA (Texto)'
        ]);

        $modosIds = [1, 2, 3, 4, 5];
        $usersIds = [1, 2, 3];
        $observaciones = [
            'Muy bien realizado el simulacro',
            'Falta mejorar la empatía con el cliente',
            'Resolución rápida y eficiente',
            'El técnico se mostró dubitativo en algunos puntos',
            'Excelente manejo de herramientas internas',
            'Buen trato, aunque un poco lento en la respuesta',
            'No se siguió el protocolo de despedida',
            'Resolvió la incidencia técnica correctamente'
        ];

        for ($i = 0; $i < 20; $i++) {
            DB::table('conversaciones')->insert([
                'usuario_id' => $usersIds[array_rand($usersIds)],
                'modo_id' => $modosIds[array_rand($modosIds)],
                'transcripcion' => 'Transcripción de prueba del simulacro #' . ($i + 1),
                'nota' => rand(5, 10),
                'observacion' => $observaciones[array_rand($observaciones)],
                'created_at' => now()->subDays(rand(1, 30)),
                'updated_at' => now()
            ]);
        }
    }
}