<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Modo;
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

        // 1. Simulacro de Voz
        Modo::create([
            'nombre' => 'Avería Crítica de Fibra Óptica',
            'descripcion' => 'Simulación de una llamada de un cliente VIP que ha perdido la conexión de fibra en su oficina y está muy alterado.',
            'dificultad' => 'dificil',
            'tipo' => 'voz',
            'prompt' => 'Eres un cliente llamado Juan que trabaja en una gestoría. Tu conexión a internet ha caído en plena jornada de impuestos. Estás muy enfadado y exiges una solución inmediata. El técnico debe calmarte, verificar tus datos y programar una visita urgente si no puede solucionarlo remotamente.',
        ]);

        // 2. Simulacro de Test - Protocolo FTTH
        $examenFTTH = [
            'preguntas' => [
                [
                    'pregunta' => '¿Cuál es el valor máximo admisible de pérdida (atenuación) en una toma de cliente para FTTH?',
                    'opciones' => [
                        'a' => '-15 dBm',
                        'b' => '-25 dBm',
                        'c' => '-30 dBm'
                    ],
                    'respuesta_correcta' => 'b'
                ],
                [
                    'pregunta' => '¿Qué componente se encarga de separar las longitudes de onda de subida y bajada en la ONT?',
                    'opciones' => [
                        'a' => 'Splitter',
                        'b' => 'Diplexor/Triplexor',
                        'c' => 'Fusionadora'
                    ],
                    'respuesta_correcta' => 'b'
                ],
                [
                    'pregunta' => '¿Qué significan las siglas ONT?',
                    'opciones' => [
                        'a' => 'Optical Network Terminal',
                        'b' => 'Output Network Technology',
                        'c' => 'Optical Node Transformer'
                    ],
                    'respuesta_correcta' => 'a'
                ]
            ]
        ];

        Modo::create([
            'nombre' => 'Examen: Protocolos FTTH',
            'descripcion' => 'Evaluación técnica sobre los estándares y componentes de la red de fibra hasta el hogar.',
            'dificultad' => 'medio',
            'tipo' => 'texto',
            'prompt' => json_encode($examenFTTH)
        ]);

        // 3. Simulacro de Test - Seguridad
        $examenSeguridad = [
            'preguntas' => [
                [
                    'pregunta' => '¿Cuál es la distancia mínima de seguridad al trabajar cerca de líneas eléctricas de baja tensión?',
                    'opciones' => [
                        'a' => '30 cm',
                        'b' => '1 metro',
                        'c' => 'No hay distancia mínima'
                    ],
                    'respuesta_correcta' => 'b'
                ],
                [
                    'pregunta' => '¿Qué EPI es obligatorio para trabajos en altura en fachadas?',
                    'opciones' => [
                        'a' => 'Solo guantes',
                        'b' => 'Arnés de seguridad, casco y botas',
                        'c' => 'Basta con calzado deportivo'
                    ],
                    'respuesta_correcta' => 'b'
                ]
            ]
        ];

        Modo::create([
            'nombre' => 'Examen: Prevención de Riesgos',
            'descripcion' => 'Prueba de conocimientos sobre seguridad laboral en instalaciones de telecomunicaciones.',
            'dificultad' => 'facil',
            'tipo' => 'texto',
            'prompt' => json_encode($examenSeguridad)
        ]);

        // 4. Simulacro de Test - Configuración de Routers
        $examenRouter = [
            'preguntas' => [
                [
                    'pregunta' => 'Para configurar un bridge en un router neutro, ¿qué protocolo se suele desactivar en el router principal?',
                    'opciones' => [
                        'a' => 'DHCP',
                        'b' => 'NAT',
                        'c' => 'Ambos pueden ser necesarios'
                    ],
                    'respuesta_correcta' => 'a'
                ],
                [
                    'pregunta' => '¿Qué banda de frecuencia Wi-Fi ofrece mayor velocidad pero menor alcance?',
                    'opciones' => [
                        'a' => '2.4 GHz',
                        'b' => '5 GHz',
                        'c' => '800 MHz'
                    ],
                    'respuesta_correcta' => 'b'
                ]
            ]
        ];

        Modo::create([
            'nombre' => 'Examen: Configuración de Equipamiento',
            'descripcion' => 'Evaluación avanzada sobre redes LAN y configuración de routers domésticos.',
            'dificultad' => 'dificil',
            'tipo' => 'texto',
            'prompt' => json_encode($examenRouter)
        ]);
    }
}