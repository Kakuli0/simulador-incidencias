<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Modo;
use App\Models\Asignacion;
use App\Models\Conversacione;
use App\Models\Pdf;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        //Evitar problemas con el cambio de hora al generar fechas aleatorias
        DB::statement('SET time_zone = "+00:00"');
        
        //1. CREACIÓN DE USUARIOS
        
        //Administradores (10)
        for ($i = 1; $i <= 10; $i++) {
            User::factory()->create([
                'name' => "Administrador $i",
                'email' => "admin$i@example.com",
                'password' => Hash::make('admin123'),
                'rol' => 'admin',
                'two_factor_setup_completed' => true //Usuarios del seeder no necesitan configurar 2FA
            ]);
        }

        //Jefes Técnicos (50)
        for ($i = 1; $i <= 50; $i++) {
            User::factory()->create([
                'name' => "Jefe Técnico $i",
                'email' => "jefe$i@example.com",
                'password' => Hash::make('jefe123'),
                'rol' => 'jefe_tecnico',
                'two_factor_setup_completed' => true //Usuarios del seeder no necesitan configurar 2FA
            ]);
        }

        //Técnicos (500)
        for ($i = 1; $i <= 500; $i++) {
            User::factory()->create([
                'name' => "Técnico $i",
                'email' => "tecnico$i@example.com",
                'password' => Hash::make('tecnico123'),
                'rol' => 'tecnico',
                'two_factor_setup_completed' => true //Usuarios del seeder no necesitan configurar 2FA
            ]);
        }

        //2. CREACIÓN DE MODOS (50 simulacros)
        $dificultades = ['facil', 'medio', 'dificil'];
        $temas = [
            'Fibra Óptica', 'Configuración Router', 'Atención al Cliente', 
            'Seguridad en el Trabajo', 'Protocolo FTTH', 'Resolución de Incidencias',
            'Soporte Remoto', 'Instalación de Equipos', 'Mantenimiento Preventivo',
            'Redes HFC', 'Telefonía IP', 'Sistemas de TV', 'Fusionado de Fibra'
        ];

        for ($i = 1; $i <= 50; $i++) {
            $tipo = ($i % 2 == 0) ? 'voz' : 'texto';
            $tema = $temas[array_rand($temas)];
            $dificultad = $dificultades[array_rand($dificultades)];

            if ($tipo == 'voz') {
                $prompt = "Eres un cliente llamado Cliente $i que tiene un problema de $tema. Estás preocupado.";
            } else {
                $examen = ['preguntas' => [['pregunta' => "¿Paso principal en $tema?", 'opciones' => ['a' => 'A', 'b' => 'B'], 'respuesta_correcta' => 'a']]];
                $prompt = json_encode($examen);
            }

            Modo::create([
                'nombre' => "Simulacro $i: $tema",
                'descripcion' => "Descripción para el simulacro de $tema.",
                'dificultad' => $dificultad,
                'tipo' => $tipo,
                'prompt' => $prompt,
            ]);
        }

        //3. CREACIÓN DE PDFS (10)
        for ($i = 1; $i <= 10; $i++) {
            Pdf::create([
                'nombre' => "Manual Técnico v$i - Gestión de Redes",
                'contenido' => "Contenido técnico del manual de referencia número $i..."
            ]);
        }

        //4. CREACIÓN DE ACTIVIDAD MASIVA
        $allModos = Modo::all();
        $tecnicos = User::where('rol', 'tecnico')->get();
        $otrosUsuarios = User::whereIn('rol', ['admin', 'jefe_tecnico'])->get();

        //Generar unos 2000-3000 simulacros en total
        foreach ($tecnicos as $tecnico) {
            //Cada técnico hace entre 3 y 8 simulacros
            $numSimulacros = rand(3, 8);
            $modosElegidos = $allModos->random($numSimulacros);
            
            foreach ($modosElegidos as $modo) {
                //Distribuimos en los últimos 12 meses para llenar el gráfico de evolución
                $randomDate = Carbon::now()->subDays(rand(0, 365))->subMinutes(rand(0, 1440));

                $asignacion = Asignacion::create([
                    'user_id' => $tecnico->id,
                    'modo_id' => $modo->id,
                    'estado' => 'completado',
                    'created_at' => $randomDate,
                    'updated_at' => $randomDate,
                ]);

                //90% de probabilidad de tener conversación
                if (rand(1, 100) <= 90) {
                    Conversacione::create([
                        'usuario_id' => $tecnico->id,
                        'modo_id' => $modo->id,
                        'transcripcion' => "Transcripción simulada masiva...",
                        'nota' => rand(20, 100) / 10, //Notas variadas de 2.0 a 10.0
                        'observacion' => "Resultado del entrenamiento técnico.",
                        'created_at' => $randomDate->copy()->addMinutes(rand(10, 45)),
                        'updated_at' => $randomDate->copy()->addMinutes(rand(10, 45)),
                    ]);
                } else {
                    $asignacion->update(['estado' => 'pendiente']);
                }
            }
        }

        //Actividad extra para otros usuarios
        foreach ($otrosUsuarios as $usuario) {
            $num = rand(1, 5);
            $modos = $allModos->random($num);
            foreach ($modos as $modo) {
                $randomDate = Carbon::now()->subDays(rand(0, 365));
                Asignacion::create(['user_id' => $usuario->id, 'modo_id' => $modo->id, 'estado' => 'completado', 'created_at' => $randomDate]);
                Conversacione::create([
                    'usuario_id' => $usuario->id,
                    'modo_id' => $modo->id,
                    'transcripcion' => "Prueba de sistema realizada por personal de gestión.",
                    'nota' => rand(70, 100) / 10,
                    'observacion' => "Simulación de control y calidad.",
                    'created_at' => $randomDate->addMinutes(10),
                    'updated_at' => $randomDate->addMinutes(10)
                ]);
            }
        }
    }
}