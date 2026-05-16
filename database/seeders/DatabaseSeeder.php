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

use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. CREACIÓN DE USUARIOS
        
        // Administradores (3)
        for ($i = 1; $i <= 3; $i++) {
            User::factory()->create([
                'name' => "Administrador $i",
                'email' => "admin$i@example.com",
                'password' => Hash::make('admin123'),
                'rol' => 'admin'
            ]);
        }

        // Jefes Técnicos (10)
        for ($i = 1; $i <= 10; $i++) {
            User::factory()->create([
                'name' => "Jefe Técnico $i",
                'email' => "jefe$i@example.com",
                'password' => Hash::make('jefe123'),
                'rol' => 'jefe_tecnico'
            ]);
        }

        // Técnicos (100)
        for ($i = 1; $i <= 100; $i++) {
            User::factory()->create([
                'name' => "Técnico $i",
                'email' => "tecnico$i@example.com",
                'password' => Hash::make('tecnico123'),
                'rol' => 'tecnico'
            ]);
        }

        // 2. CREACIÓN DE MODOS (30 simulacros)
        $dificultades = ['facil', 'medio', 'dificil'];
        $temas = [
            'Fibra Óptica', 'Configuración Router', 'Atención al Cliente', 
            'Seguridad en el Trabajo', 'Protocolo FTTH', 'Resolución de Incidencias',
            'Soporte Remoto', 'Instalación de Equipos', 'Mantenimiento Preventivo'
        ];

        for ($i = 1; $i <= 30; $i++) {
            $tipo = ($i % 2 == 0) ? 'voz' : 'texto';
            $tema = $temas[array_rand($temas)];
            $dificultad = $dificultades[array_rand($dificultades)];

            if ($tipo == 'voz') {
                $prompt = "Eres un cliente llamado Cliente $i que tiene un problema de $tema. Estás un poco preocupado y necesitas que el técnico te explique paso a paso qué está pasando. El técnico debe ser amable y profesional.";
            } else {
                $examen = [
                    'preguntas' => [
                        [
                            'pregunta' => "¿Cuál es el paso principal en $tema?",
                            'opciones' => ['a' => 'Opción A', 'b' => 'Opción B', 'c' => 'Opción C'],
                            'respuesta_correcta' => 'a'
                        ],
                        [
                            'pregunta' => "¿Qué herramienta se usa para $tema?",
                            'opciones' => ['a' => 'Herramienta 1', 'b' => 'Herramienta 2', 'c' => 'Herramienta 3'],
                            'respuesta_correcta' => 'b'
                        ]
                    ]
                ];
                $prompt = json_encode($examen);
            }

            Modo::create([
                'nombre' => "Simulacro $i: $tema",
                'descripcion' => "Descripción detallada para el simulacro de $tema número $i.",
                'dificultad' => $dificultad,
                'tipo' => $tipo,
                'prompt' => $prompt,
            ]);
        }

        // 3. CREACIÓN DE PDFS
        $pdfsContent = [
            ['nombre' => 'Manual de Instalación FTTH', 'contenido' => 'Guía completa sobre la instalación de fibra óptica hasta el hogar...'],
            ['nombre' => 'Protocolo de Seguridad Eléctrica', 'contenido' => 'Normas básicas para evitar accidentes eléctricos en instalaciones...'],
            ['nombre' => 'Configuración Avanzada ONT/Router', 'contenido' => 'Pasos detallados para configurar equipos de última generación...'],
            ['nombre' => 'Atención al Cliente Conflictivo', 'contenido' => 'Técnicas de psicología y comunicación para manejar situaciones tensas...'],
            ['nombre' => 'Mantenimiento de Redes HFC', 'contenido' => 'Procedimientos para el mantenimiento de redes híbridas fibra-coaxial...'],
        ];

        foreach ($pdfsContent as $pdfData) {
            Pdf::create($pdfData);
        }

        // 4. CREACIÓN DE ASIGNACIONES Y CONVERSACIONES (Actividad)
        $allModos = Modo::all();
        $tecnicos = User::where('rol', 'tecnico')->get();
        $otrosUsuarios = User::whereIn('rol', ['admin', 'jefe_tecnico'])->get();

        // Actividad para Técnicos (Respetando asignaciones)
        foreach ($tecnicos as $tecnico) {
            // Asignar entre 2 y 5 simulacros aleatorios
            $modosAsignados = $allModos->random(rand(2, 5));
            
            foreach ($modosAsignados as $modo) {
                // Generamos una fecha aleatoria en los últimos 6 meses
                $randomDate = Carbon::now()->subDays(rand(0, 180))->subMinutes(rand(0, 1440));

                $asignacion = Asignacion::create([
                    'user_id' => $tecnico->id,
                    'modo_id' => $modo->id,
                    'estado' => 'completado',
                    'created_at' => $randomDate,
                    'updated_at' => $randomDate,
                ]);

                // Crear resultado (conversación) para el 80% de las asignaciones
                if (rand(1, 10) <= 8) {
                    Conversacione::create([
                        'usuario_id' => $tecnico->id,
                        'modo_id' => $modo->id,
                        'transcripcion' => "Transcripción simulada para el técnico " . $tecnico->name . " en el modo " . $modo->nombre,
                        'nota' => rand(30, 100) / 10, // Rango de notas más amplio
                        'observacion' => "El técnico demostró buen manejo de la situación de " . $modo->nombre,
                        'created_at' => $randomDate->copy()->addMinutes(rand(10, 30)),
                        'updated_at' => $randomDate->copy()->addMinutes(rand(10, 30)),
                    ]);
                } else {
                    $asignacion->update(['estado' => 'pendiente']);
                }
            }
        }

        // Actividad para Admins y Jefes Técnicos
        foreach ($otrosUsuarios as $usuario) {
            $modosHechos = $allModos->random(rand(1, 3));
            
            foreach ($modosHechos as $modo) {
                $randomDate = Carbon::now()->subDays(rand(0, 180))->subMinutes(rand(0, 1440));

                Asignacion::create([
                    'user_id' => $usuario->id,
                    'modo_id' => $modo->id,
                    'estado' => 'completado',
                    'created_at' => $randomDate,
                    'updated_at' => $randomDate,
                ]);

                Conversacione::create([
                    'usuario_id' => $usuario->id,
                    'modo_id' => $modo->id,
                    'transcripcion' => "Prueba de sistema realizada por " . $usuario->name,
                    'nota' => rand(70, 100) / 10,
                    'observacion' => "Simulación de control.",
                    'created_at' => $randomDate->copy()->addMinutes(rand(5, 15)),
                    'updated_at' => $randomDate->copy()->addMinutes(rand(5, 15)),
                ]);
            }
        }
    }
}