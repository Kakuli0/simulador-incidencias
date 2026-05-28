<?php

namespace App\Services;

use App\Models\User;
use App\Models\Conversacione;
use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\PromptService;
use App\Models\Modo;
use App\Models\Asignacion;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Models\Pdf;
use Smalot\PdfParser\Parser;
use Illuminate\Support\Facades\Auth;

class GestionService {
    //Mapeo de acentos para búsquedas insensibles a acentos
    private const acentos = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        'À' => 'a', 'È' => 'e', 'Ì' => 'i', 'Ò' => 'o', 'Ù' => 'u',
        'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u',
        'Ä' => 'a', 'Ë' => 'e', 'Ï' => 'i', 'Ö' => 'o', 'Ü' => 'u',
    ];

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function inicio() {
        $modos = Modo::paginate(6); //Obtiene todos los modos de simulacro

        //Calcula la distribución de calificaciones agrupada por modo
        $conversaciones = Conversacione::all(['nota', 'modo_id']);
        $total = $conversaciones->count();

        $estadisticas = [
            'sobresaliente' => 0, //9 - 10
            'notable'       => 0, //7 - 8.99
            'suficiente'    => 0, //5 - 6.99
            'suspendido'    => 0, //0 - 4.99
        ];

        $estadisticasPorModo = [];

        foreach ($conversaciones as $c) {
            $mid = $c->modo_id;

            if (!isset($estadisticasPorModo[$mid])) {
                $estadisticasPorModo[$mid] = ['sobresaliente' => 0, 'notable' => 0, 'suficiente' => 0, 'suspendido' => 0, 'total' => 0];
            }
            $estadisticasPorModo[$mid]['total']++;

            if ($c->nota >= 9)       { $estadisticas['sobresaliente']++; $estadisticasPorModo[$mid]['sobresaliente']++; }
            elseif ($c->nota >= 7)   { $estadisticas['notable']++;       $estadisticasPorModo[$mid]['notable']++; }
            elseif ($c->nota >= 5)   { $estadisticas['suficiente']++;    $estadisticasPorModo[$mid]['suficiente']++; }
            else                     { $estadisticas['suspendido']++;    $estadisticasPorModo[$mid]['suspendido']++; }
        }

        return compact('modos', 'estadisticas', 'total', 'estadisticasPorModo');
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param Request $request
     * @return array
     */
    public static function ver_simulacros(Request $request) {
        //Solo necesitamos los modos distintos para el select del filtro (si se usara en la vista)
        $modosDistintos = Modo::all(); 
        
        //Devolvemos una colección vacía para no congelar la página al cargar la vista
        $conversaciones = collect();

        return compact('conversaciones', 'modosDistintos');
    }

    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return array
     */
    public static function ver_transcripcion(Request $request) {
        $conversacion = $request->conversacion_detalle;

        //Decodificamos la transcripción según el tipo
        $datos_transcripcion = json_decode($conversacion->transcripcion, true);

        return [
            'conversacion' => $conversacion,
            'datos_examen' => ($conversacion->modo_tipo === 'texto') ? $datos_transcripcion : null,
            'historial_voz' => ($conversacion->modo_tipo === 'voz') ? $datos_transcripcion : null
        ];
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return array
     */
    public static function configurar_simulacros(Request $request) {
        $query = Modo::query(); //Obtiene todos los modos de simulacro

        //Filtra por dificultad
        if ($request->filled('dificultad')) {
            $query->where('dificultad', $request->dificultad);
        }

        //Obtiene todos los modos de simulacro paginados
        $modos = $query->paginate(6)->withQueryString();
        $pdfs = Pdf::all(); //Obtiene todos los PDFs de la tabla pdfs

        return compact('modos', 'pdfs');
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function store_modo(DynamicRequestValidator $request) {
        try {
            $data = $request->only(['nombre', 'descripcion', 'dificultad', 'tipo', 'prompt']);

            //Si es tipo texto, procesamos el PDF o el texto manual
            if ($request->tipo === 'texto') {
                $sourceText = '';

                //1. Prioridad: PDF de la base de datos
                if ($request->filled('pdf_db_id')) {
                    $pdfDb = Pdf::find($request->pdf_db_id);
                    if ($pdfDb) {
                        $sourceText = $pdfDb->contenido;
                    }
                }
                //2. Prioridad: PDF subido por el usuario
                if (empty($sourceText) && $request->hasFile('pdf_file')) {
                    $parser = new Parser();
                    $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
                    $sourceText = $pdf->getText();
                }
                //3. Prioridad: Texto manual
                if (empty($sourceText) && $request->filled('extra_text')) {
                    $sourceText = $request->extra_text;
                }

                //Si tenemos texto de origen y NO tenenos ya un prompt (JSON) generado
                if (!empty($sourceText) && empty($data['prompt'])) {
                    //Llamada a la IA para generar el prompt
                    $promptExamen = PromptService::generarPromptTest([
                        'prompt' => $sourceText,
                        'dificultad' => $request->dificultad,
                        'datos-extras' => $request->datos_extras
                    ]);

                    //Si no se ha podido generar el prompt
                    if (!$promptExamen) {
                        return redirect()->back()->with('error', 'No se ha podido procesar el contenido con la IA.');
                    }

                    $data['prompt'] = $promptExamen; //Asigna el prompt generado
                }
            }

            Modo::create($data); //Crea el modo de simulacro
            return redirect()->back()->with('success', 'Modo de simulacro creado correctamente.'); //Redirige a la vista de simulacros
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al crear el modo: ' . $e->getMessage()); //Redirige a la vista de simulacros con el error
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function destroy_modo(Modo $modo) {
        //Intenta eliminar el modo de simulacro
        try {
            $modo->delete(); //Elimina el modo de simulacro
            return redirect()->back()->with('success', 'Modo eliminado con éxito.'); //Redirige a la vista de simulacros
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'No se ha podido eliminar el modo.'); //Redirige a la vista de simulacros con el error
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return Modo
     */
    public static function get_modo(Modo $modo) {
        return $modo;
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public static function generar_prompt(Request $request) {
        $tipo = $request->input('tipo', 'voz'); //Obtiene el tipo de simulacro

        $promptContent = $request->prompt;

        //Si se proporciona un ID de PDF de la base de datos, usamos su contenido
        if ($request->filled('pdf_db_id')) {
            $pdfDb = Pdf::find($request->pdf_db_id);
            if ($pdfDb) {
                $promptContent = $pdfDb->contenido;
            }
        }

        //Recopila los datos del prompt
        $datosPrompt = [
            "nombre" => $request->nombre,
            "descripcion" => $request->descripcion,
            "dificultad" => $request->dificultad,
            "tematica" => $request->tematica,
            "prompt" => $promptContent,
            "datos-extras" => $request->datos_extras,
        ];

        //Decidimos que servicio usar
        if ($tipo === 'texto') {
            $prompt = PromptService::generarPromptTest($datosPrompt);
        } else {
            $prompt = PromptService::generarPromptVoz($datosPrompt);
        }

        //Si la peticion es AJAX, devolvemos el prompt en JSON
        if ($request->ajax() || $request->wantsJson()) {
            if (!$prompt) {
                return response()->json(['error' => 'No se ha podido generar el prompt.'], 500);
            }
            return response()->json(['prompt' => $prompt]);
        }

        //Si no es AJAX, devolvemos la vista con el prompt
        if (!$prompt) {
            return redirect()->back()->with('error', 'No se ha podido generar el prompt.');
        }

        //Obtiene todos los modos de simulacro y lo cargamos en la vista
        $modos = Modo::paginate(6);
        return view('gestion.configurar_simulacros', compact('prompt', 'modos'));
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function crear_usuarios() {
        return User::all();
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function store_usuarios(DynamicRequestValidator $request) {
        try {
            //Crea el usuario
            User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'rol' => $request->rol,
            ]);

            //Redirige a la vista de crear usuarios con el mensaje de exito
            return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario creado exitosamente');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al crear el usuario: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function update_usuarios(DynamicRequestValidator $request, User $user) {
        try {
            $user->name = $request->name;
            $user->email = $request->email;
            $user->rol = $request->rol;

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $user->save();

            return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario actualizado exitosamente');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al actualizar el usuario: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function destroy_usuarios(User $user) {
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'No puedes eliminarte a ti mismo.');
        }

        $user->delete();

        return redirect()->route('gestion.crear_usuarios')->with('success', 'Usuario eliminado exitosamente');
    }

    /**
     * @author Rafael Angel
     * @param Request $request
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function buscar_usuarios(Request $request) {
        $buscar = $request->query('buscar'); //Obtiene el nombre del usuario a buscar
        return User::where('name', 'LIKE', "%{$buscar}%")->get(); //Busca los usuarios por nombre
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param string $text
     * @return string
     * Normaliza un texto removiendo acentos y convirtiéndolo a minúsculas
     */
    private static function normalizarTexto(string $text): string {
        return strtr(mb_strtolower($text, 'UTF-8'), self::acentos);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param string $column
     * @return string
     * Genera una expresión SQL para comparaciones insensibles a acentos
     */
    private static function columnaInsensibleAcentos(string $column): string {
        $expression = "LOWER({$column})";
        foreach (self::acentos as $accent => $plain) {
            $expression = "REPLACE({$expression}, '{$accent}', '{$plain}')";
        }

        return $expression;
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param $query
     * @param string $column
     * @param string $value
     * @return mixed
     * Aplica un where insensible a acentos a una query
     */
    private static function aplicarBusquedaInsensibleAcentos($query, string $column, string $value) {
        $normalized = self::normalizarTexto($value);
        $columnExpression = self::columnaInsensibleAcentos($column);

        return $query->whereRaw("{$columnExpression} LIKE ?", ["%{$normalized}%"]);
    }

    public static function asignarSimulacro(Request $request) {
        $modosQuery = Modo::query();
        if ($request->filled('filtro_simulacro')) {
            self::aplicarBusquedaInsensibleAcentos($modosQuery, 'nombre', $request->filtro_simulacro);
        } else {
            $modosQuery->limit(5);
        }
        $modos = $modosQuery->get();

        $tecnicosQuery = User::where('rol', 'tecnico');
        if ($request->filled('filtro_tecnico')) {
            self::aplicarBusquedaInsensibleAcentos($tecnicosQuery, 'name', $request->filtro_tecnico);
        } else {
            $tecnicosQuery->limit(5);
        }
        $tecnicos = $tecnicosQuery->get();

        return compact('modos', 'tecnicos');
    }

    
    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function store_asignacion(DynamicRequestValidator $request) {
        try {
            $userIds = $request->input('tecnicos', []);
            $modoIds = $request->input('modos', []);

            if (empty($userIds) || empty($modoIds)) {
                return redirect()->back()->with('error', 'Debes seleccionar al menos un simulacro y un técnico.');
            }

            $asignados = 0;
            $existentes = 0;

            foreach ($userIds as $userId) {
                foreach ($modoIds as $modoId) {
                    $existe = Asignacion::where('user_id', $userId)
                        ->where('modo_id', $modoId)
                        ->exists();

                    if (!$existe) {
                        Asignacion::create([
                            'user_id' => $userId,
                            'modo_id' => $modoId,
                            'estado' => 'pendiente',
                        ]);
                        $asignados++;
                    } else {
                        $existentes++;
                    }
                }
            }

            $msg = "Se han asignado $asignados simulacros correctamente.";
            if ($existentes > 0) {
                $msg .= " ($existentes asignaciones omitidas por estar ya pendientes).";
            }

            return redirect()->back()->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al asignar el simulacro: ' . $e->getMessage());
        }
    }

    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param Request $request
     * @return array
     */
    public static function realizar_simulacro(Request $request) {
        //Obtenemos el modo de simulacro mediante el middleware
        $modo = $request->modo_simulacro;

        $examen = null;
        //Si el modo es de tipo texto, limpiamos y decodificamos el JSON del prompt para generar las preguntas
        if ($modo->tipo === 'texto') {
            $json = preg_replace('/^```json|```$/m', '', $modo->prompt);
            $examen = json_decode($json, true);
        }

        return [
            'modo' => $modo,
            'examen' => $examen
        ];
    }

    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param DynamicRequestValidator $request
     * @return array|\Illuminate\Http\RedirectResponse
     */
    public static function corregir_simulacro(DynamicRequestValidator $request) {
        //Limpiamos el JSON del examen que viene en un campo oculto del formulario
        $json = preg_replace('/^```json|```$/m', '', $request->examen);
        $examen = json_decode($json, true);

        if (!$examen || !isset($examen['preguntas'])) {
            return redirect()->back()->with('error', 'Error al procesar el examen.');
        }

        $respuestas = $request->respuestas;
        $correctas = 0;
        $total = count($examen['preguntas']);

        //Comparación de respuestas del usuario con la respuesta_correcta del JSON
        foreach ($examen['preguntas'] as $i => $pregunta) {
            if (isset($respuestas[$i]) && $respuestas[$i] == $pregunta['respuesta_correcta']) {
                $correctas++;
            }
        }

        //Cálculo de nota sobre 10
        $nota = ($total > 0) ? ($correctas / $total) * 10 : 0;

        $modo = $request->modo_simulacro;
        $observaciones = PromptService::evaluarExamen($modo, $examen, $respuestas, $nota);

        //Registro de la conversación en la BD
        Conversacione::create([
            'usuario_id' => Auth::id(),
            'modo_id' => $request->modo_id,
            'transcripcion' => json_encode([
                'preguntas' => $examen['preguntas'],
                'respuestas_usuario' => $respuestas
            ]),
            'nota' => $nota,
            'observacion' => $observaciones
        ]);

        return [
            'modo' => $modo,
            'examen' => $examen,
            'nota' => $nota,
            'correctas' => $correctas,
            'total' => $total,
            'observaciones' => $observaciones,
            'respuestas' => $respuestas
        ];
    }

    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function finalizar_voz(Request $request) {
        $modo = $request->modo_simulacro;
        $history = json_decode($request->history, true) ?? [];

        //Llamada al servicio de IA para evaluar la conversación de voz
        $evaluacion = PromptService::evaluarConversacion($modo, $history);

        //Guardamos la transcripción y el resultado
        Conversacione::create([
            'usuario_id' => Auth::id(),
            'modo_id' => $request->modo_id,
            'transcripcion' => json_encode($history),
            'nota' => $evaluacion['nota'] ?? 0,
            'observacion' => $evaluacion['observaciones'] ?? 'Sin observaciones'
        ]);

        return redirect()->route('gestion.inicio')->with('success', 'Simulacro de voz finalizado y evaluado correctamente.');
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function storePDF(DynamicRequestValidator $request) {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($request->file('pdf_file')->getPathname());
            $text = $pdf->getText();

            //Recorte del contenido si es demasiado extenso para la IA
            $limite = 25000; //Limite de palabras
            $recortado = false; //Controlador de recorte

            //Si la longitud del pdf es mayor al limite
            if (mb_strlen($text) > $limite) {
                $text = mb_substr($text, 0, $limite); //Se corta el contenido del pdf segun el limite
                $recortado = true;
            }

            Pdf::create([
                'nombre' => $request->nombrePDF,
                'contenido' => $text
            ]);

            $mensaje = $recortado
                ? 'PDF subido con éxito, pero el contenido ha sido recortado para optimizar el rendimiento de la IA.'
                : 'PDF subido y procesado correctamente.';

            return redirect()->back()->with('success', $mensaje);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Error al procesar el PDF: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function updatePDF(DynamicRequestValidator $request, Pdf $pdf) {
        try {
            $pdf->nombre = $request->nombrePDF;

            if ($request->hasFile('pdf_file')) {
                $parser = new Parser();
                $pdfFile = $parser->parseFile($request->file('pdf_file')->getPathname());
                $text = $pdfFile->getText();
                $limit = 25000;
                if (mb_strlen($text) > $limit) {
                    $text = mb_substr($text, 0, $limit);
                }
                $pdf->contenido = $text;
            }

            $pdf->save();

            return redirect()->route('gestion.subirPDF')->with('success', 'PDF actualizado correctamente.');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Error al actualizar el PDF: ' . $e->getMessage());
        }
    }
}
