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
            'prompt' => 'Actúa como un formador experto en soporte técnico de una empresa de telecomunicaciones (telefonía fija, Internet, televisión y móvil).

                Genera un examen tipo test para evaluar a un agente de call center.

                Condiciones:
                - 10 preguntas
                - 3 opciones por pregunta (A, B, C)
                - Solo una correcta
                - Nivel de dificultad: medio
                - Temas: incidencias reales (internet caído, router, TV sin señal, problemas de cobertura móvil, configuración)

                Formato de respuesta:
                1. Pregunta
                A)
                B)
                C)
                Respuesta correcta: X

                No añadas explicaciones.',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Examen tipo desarrollo',
            'descripcion' => 'Examen tipo desarrollo',
            'dificultad' => 'facil',
            'prompt' => 'Actúa como un formador de soporte técnico en telecomunicaciones.

                Genera 3 preguntas de desarrollo para evaluar a un agente de call center.

                Condiciones:
                - Preguntas abiertas
                - Enfocadas a resolución de problemas reales
                - Nivel medio-alto

                Ejemplos de temas:
                - Diagnóstico de fallo de internet
                - Atención a cliente enfadado
                - Proceso de resolución de incidencias

                Formato:
                1. Pregunta
                2. Pregunta
                3. Pregunta

                No incluyas respuestas.',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('modos')->insert([
            'nombre' => 'Simulacro llamada IA (Voz)',
            'descripcion' => 'Simulacro llamada IA (Voz)',
            'dificultad' => 'facil',
            'prompt' => 'Actúa como un cliente de una empresa de telecomunicaciones que llama al servicio técnico.
                Contexto:
                - Tienes un problema real con el servicio
                - No eres técnico
                - Respondes como un cliente normal

                Condiciones:
                - No des soluciones técnicas
                - No ayudes al agente
                - Responde solo a lo que te preguntan
                - Usa lenguaje natural, como en una llamada real

                Comportamiento:
                - Puedes estar frustrado o confundido
                - Respuestas cortas y realistas
                - No hables como una IA

                Incidencia:
                "No tengo conexión a Internet desde esta mañana. El router parece encendido pero no funciona."

                Objetivo:
                Mantener una conversación realista para que el agente diagnostique el problema.
                Evalúa la actuación del agente en base a:
                - Diagnóstico correcto
                - Comunicación
                - Claridad

                Devuelve puntuación del 1 al 10 y feedback.',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        /* CLIENTE ENFADADO 
         Actúa como un cliente muy enfadado porque lleva días sin servicio de internet.
            - Interrumpe
            - Muestra frustración
            - Responde de forma poco colaborativa
            - No des información completa fácilmente
         */
        /* CLIENTE CONFUSO
        Actúa como un cliente con pocos conocimientos técnicos.
            - No entiende términos técnicos
            - Se equivoca al describir el problema
            - Necesita explicaciones simples
        */
        /* CLIENTE TÉCNICO
        Actúa como un cliente con conocimientos técnicos.
            - Da información detallada
            - Usa términos técnicos
            - Espera soluciones rápidas
        */

        /** PROMPT
         * Evalúa la actuación del agente en base a:
         *                 - Diagnóstico correcto
         *                 - Comunicación
         *                 - Claridad
         *                 Devuelve puntuación del 1 al 10 y feedback. 
         */

        $modosIds = [1, 2, 3];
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