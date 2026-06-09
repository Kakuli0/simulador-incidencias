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
use App\Models\Objetivo;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Models\Pdf;
use Smalot\PdfParser\Parser;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use App\Services\DashboardExportService;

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
        $modos = Modo::all(); //Obtiene todos los modos de simulacro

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
        $query = Conversacione::with(['user', 'modo']);

        //Filtro por nombre de tecnico
        if ($request->filled('nombre_tecnico')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->nombre_tecnico . '%');
            });
        }

        //Filtro por nombre/ID del simulacro (modo)
        if ($request->filled('nombre_simulacros')) {
            $query->where('modo_id', $request->nombre_simulacros);
        }
        if ($request->filled('nombre_simulacro')) {
            $query->whereHas('modo', function ($q) use ($request) {
                $q->where('nombre', 'LIKE', '%' . $request->nombre_simulacro . '%');
            });
        }

        //Ordenar por notas
        if ($request->filled('ordenar_notas')) {
            $direccion = $request->ordenar_notas === 'mayorNotas' ? 'DESC' : 'ASC';
            $query->orderBy('conversaciones.nota', $direccion);
        } else {
            $query->orderBy('conversaciones.created_at', 'DESC'); //Por defecto los más recientes
        }

        if ($request->ajax()) {
            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->orderColumn('tecnico', function ($query, $order) {
                    $query->orderBy(User::select('name')->whereColumn('users.id', 'conversaciones.usuario_id'), $order);
                })
                ->orderColumn('simulacro', function ($query, $order) {
                    $query->orderBy(Modo::select('nombre')->whereColumn('modos.id', 'conversaciones.modo_id'), $order);
                })
                ->orderColumn('dificultad', function ($query, $order) {
                    $query->orderBy(Modo::select('dificultad')->whereColumn('modos.id', 'conversaciones.modo_id'), $order);
                })
                ->orderColumn('nota', 'conversaciones.nota $1')
                ->orderColumn('observacion', 'conversaciones.observacion $1')
                ->orderColumn('fecha', 'conversaciones.created_at $1')
                ->setRowId('id')
                ->setRowAttr([
                    'data-url' => function($row) {
                        return route('gestion.transcripcion_mostrar', $row->id);
                    }
                ])
                ->addColumn('tecnico', function ($row) {
                    return '<span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">' . e($row->user?->name ?? 'N/A') . '</span>';
                })
                ->addColumn('simulacro', function ($row) {
                    $nombre = $row->modo?->nombre ?? 'Sin simulacro';
                    $truncated = strlen($nombre) > 50 ? substr($nombre, 0, 50) . '...' : $nombre;
                    return '<span class="text-[15px] font-[700] text-[#1E293B] group-hover:text-[#2F80FF] transition-colors" title="' . e($nombre) . '">' . e($truncated) . '</span>';
                })
                ->addColumn('dificultad', function ($row) {
                    $dificultad = $row->modo?->dificultad ?? 'N/A';
                    $colorClass = '';
                    if ($dificultad === 'facil') $colorClass = 'bg-[#16A34A]/10 text-[#16A34A]';
                    if ($dificultad === 'medio') $colorClass = 'bg-[#F4B400]/10 text-[#F4B400]';
                    if ($dificultad === 'dificil') $colorClass = 'bg-[#EF4444]/10 text-[#EF4444]';
                    return '<span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider ' . $colorClass . '">' . e($dificultad) . '</span>';
                })
                ->addColumn('nota', function ($row) {
                    return '<span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">' . number_format((float) $row->nota, 1) . '</span>';
                })
                ->addColumn('observacion', function ($row) {
                    $obs = $row->observacion ?? '';
                    $truncated = strlen($obs) > 100 ? substr($obs, 0, 100) . '...' : $obs;
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400" title="' . e($obs) . '">' . e($truncated) . '</span>';
                })
                ->addColumn('fecha', function ($row) {
                    return '<span class="text-[14px] font-[600] text-[#1E293B] dark:text-gray-200">' . $row->created_at->format('d/m/Y H:i') . '</span>';
                })
                ->rawColumns(['tecnico', 'simulacro', 'dificultad', 'nota', 'observacion', 'fecha'])
                ->make(true);
        }

        $conversaciones = $query->get();
        $modosDistintos = Modo::all(); //Para el dropdown de filtros

        return compact('conversaciones', 'modosDistintos');
    }

    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return array
     */
    public static function ver_transcripcion(Request $request) {
        $conversacion = $request->attributes->get('conversacion_detalle');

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
                        $message = 'No se ha podido procesar el contenido con la IA.';
                        if ($request->wantsJson() || $request->ajax()) {
                            return response()->json(['error' => $message], 400);
                        }
                        return redirect()->back()->with('error', $message);
                    }

                    $data['prompt'] = $promptExamen; //Asigna el prompt generado
                }
            }

            Modo::create($data); //Crea el modo de simulacro
            $message = 'Modo de simulacro creado correctamente.';
            
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $message], 201);
            }
            return redirect()->back()->with('success', $message);
        } catch (Exception $e) {
            $message = 'Error al crear el modo: ' . $e->getMessage();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => $message], 400);
            }
            return redirect()->back()->with('error', $message);
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Modo $modo
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function destroy_modo(Modo $modo) {
        try {
            $modo->delete();
            $message = 'Modo eliminado con éxito.';
            
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['success' => true, 'message' => $message], 200);
            }
            return redirect()->back()->with('success', $message);
        } catch (Exception $e) {
            $message = 'No se ha podido eliminar el modo.';
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['error' => $message], 400);
            }
            return redirect()->back()->with('error', $message);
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
    public static function crear_usuarios(Request $request) {
        if ($request->ajax()) {
            $query = User::query();
            $filter = trim((string) ($request->input('filter') ?? $request->input('search.value')));
            $rol = $request->input('rol');

            if (!empty($rol)) {
                $query->where('rol', $rol);
            }

            if (!empty($filter)) {
                $query->where(function ($subQuery) use ($filter) {
                    $subQuery->where('name', 'like', "%{$filter}%")
                        ->orWhere('email', 'like', "%{$filter}%")
                        ->orWhere('rol', 'like', "%{$filter}%");
                });
            }

            return DataTables::of($query)
                ->addColumn('name', function($row) {
                    return '<span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">' . $row->name . '</span>';
                })
                ->addColumn('email', function($row) {
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">' . $row->email . '</span>';
                })
                ->addColumn('rol', function($row) {
                    $rolMap = [
                        'admin' => 'Administrador',
                        'jefe_tecnico' => 'Jefe Técnico',
                        'tecnico' => 'Técnico'
                    ];
                    $rolDisplay = $rolMap[$row->rol] ?? $row->rol;
                    
                    $colorClass = '';
                    if ($rolDisplay === 'Técnico') $colorClass = 'bg-[#2F80FF]/10 text-[#2F80FF]';
                    if ($rolDisplay === 'Jefe Técnico') $colorClass = 'bg-[#9333EA]/10 text-[#9333EA]';
                    if ($rolDisplay === 'Administrador') $colorClass = 'bg-[#EF4444]/10 text-[#EF4444]';
                    
                    return '<span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider '.$colorClass.'">' . $rolDisplay . '</span>';
                })
                ->addColumn('acciones', function($row) {
                    $jsonUser = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                    
                    $html = '<div class="flex gap-3">';
                    $html .= '<button onclick="editUser('.$jsonUser.')" class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>';
                    
                    if ($row->id !== Auth::id()) {
                        $html .= '<form action="'.route('gestion.destroy_usuarios', $row->id).'" method="POST" class="inline" onsubmit="return confirm(\'¿Estás seguro de que quieres eliminar este usuario?\')">';
                        $html .= csrf_field();
                        $html .= method_field('DELETE');
                        $html .= '<button type="submit" class="text-[#EF4444] hover:text-[#DC2626] transition-colors" title="Eliminar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>';
                        $html .= '</form>';
                    }
                    $html .= '</div>';
                    
                    return $html;
                })
                ->rawColumns(['name', 'email', 'rol', 'acciones'])
                ->make(true);
        }

        return collect();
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

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return array
     * Prepara los datos necesarios para la vista de asignar simulacro, aplicando filtros de búsqueda insensibles a acentos para técnicos y simulacros
     */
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
        //Intenta crear la asignación
        try {
            //Verificar si el usuario ya tiene este modo asignado
            $existe = Asignacion::where('user_id', $request->user_id)
                ->where('modo_id', $request->modo_id)
                ->exists();

            if ($existe) {
                return redirect()->back()->with('error', 'El usuario ya tiene asignado este simulacro.');
            }

            Asignacion::create([
                'user_id' => $request->user_id,
                'modo_id' => $request->modo_id,
                'estado' => 'pendiente',
            ]);

            //Devuelve la vista de asignar simulacro con el mensaje de exito
            return redirect()->back()->with('success', 'Simulacro asignado correctamente.');
        } catch (Exception $e) {
            //Devuelve la vista de asignar simulacro con el mensaje de error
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
        $modo = $request->attributes->get('modo_simulacro');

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

        $modo = $request->attributes->get('modo_simulacro');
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
        $modo = $request->attributes->get('modo_simulacro');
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
     * @param Request $request
     * @return mixed
     * Devuelve la información para el datatable de PDFs
     */
    public static function subirPDF(Request $request) {
        if ($request->ajax()) {
            $query = Pdf::query();
            $filter = trim((string) ($request->input('filter') ?? $request->input('search.value')));

            if (!empty($filter)) {
                $query->where(function ($subQuery) use ($filter) {
                    $subQuery->where('nombre', 'like', "%{$filter}%")
                        ->orWhere('contenido', 'like', "%{$filter}%");
                });
            }

            return DataTables::of($query)
                ->addColumn('nombre', function ($row) {
                    return '<span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">' . e($row->nombre) . '</span>';
                })
                ->addColumn('contenido', function ($row) {
                    $contenido = (string) ($row->contenido ?? '');
                    $preview = mb_strlen($contenido) > 120 ? mb_substr($contenido, 0, 120) . '...' : $contenido;
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">' . e($preview) . '</span>';
                })
                ->addColumn('acciones', function ($row) {
                    $jsonPdf = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');

                    $html = '<div class="flex gap-3">';
                    $html .= '<button onclick="editPDF(' . $jsonPdf . ')" class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>';
                    $html .= '<form action="' . route('gestion.destroyPDF', $row->id) . '" method="POST" class="inline" onsubmit="return confirm(\'¿Estás seguro de que quieres eliminar este PDF?\')">';
                    $html .= csrf_field();
                    $html .= method_field('DELETE');
                    $html .= '<button type="submit" class="text-[#EF4444] hover:text-[#DC2626] transition-colors" title="Eliminar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>';
                    $html .= '</form>';
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['nombre', 'contenido', 'acciones'])
                ->make(true);
        }
        return [];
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

    /**
     * @author Alonso Coronado Alcalde
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function destroyPDF(Pdf $pdf) {
        try {
            $pdf->delete();
            return redirect()->route('gestion.subirPDF')->with('success', 'PDF eliminado correctamente.');
        } catch (Exception $e) {
            return redirect()->route('gestion.subirPDF')->with('error', 'Error al eliminar el PDF: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return array
     * Prepara todos los datos necesarios para el dashboard
     */
    public static function mostrar_dashboard() {
        $ahora = Carbon::now();
        $mesActual = $ahora->month;
        $anioActual = $ahora->year;
        $inicioMes = $ahora->copy()->startOfMonth();
        $finMes = $ahora->copy()->endOfMonth();

        //KPI 1: Simulacros realizados este mes
        $simulacros_este_mes = Conversacione::whereBetween('created_at', [$inicioMes, $finMes])->count();

        //KPI 2: Nota media global (sobre 10)
        $nota_media_global = round((float) Conversacione::avg('nota') ?? 0, 1);

        //KPI 3: Tasa de aprobados (nota >= 5)
        $total_conv = Conversacione::count();
        $aprobados = Conversacione::where('nota', '>=', 5)->count();
        $tasa_aprobados = $total_conv > 0 ? round(($aprobados / $total_conv) * 100, 1) : 0;

        //KPI 4: Tecnicos activos este mes (al menos 1 simulacro)
        $tecnicos_activos = Conversacione::whereBetween('created_at', [$inicioMes, $finMes])
            ->distinct('usuario_id')
            ->count('usuario_id');

        //KPI 5: Asignaciones pendientes
        $asignaciones_pendientes = Asignacion::where('estado', 'pendiente')->count();

        //Objetivos del mes actual para las barras de progreso
        $objetivos_mes_collection = Objetivo::where('mes', $mesActual)
            ->where('anio', $anioActual)
            ->get();

        //Actualizar automáticamente los valores reales en la base de datos
        $valores_actuales = [
            self::getKpisDisponibles()[0] => $simulacros_este_mes,
            self::getKpisDisponibles()[1] => $nota_media_global,
            self::getKpisDisponibles()[2] => $tasa_aprobados,
            self::getKpisDisponibles()[3] => $tecnicos_activos,
            self::getKpisDisponibles()[4] => $asignaciones_pendientes,
        ];

        foreach ($objetivos_mes_collection as $obj) {
            if (isset($valores_actuales[$obj->nombre])) {
                $obj->valor = $valores_actuales[$obj->nombre];
                if ($obj->isDirty('valor')) {
                    $obj->save();
                }
            }
        }

        $objetivos_mes = $objetivos_mes_collection->keyBy('nombre'); //Indexados por nombre para acceso rápido en la vista

        //Datos para el grafico simulacros por modo (Top 10)
        $simulacros_por_modo = Conversacione::join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->select('modos.nombre', DB::raw('COUNT(*) as total'), DB::raw('ROUND(AVG(nota), 1) as nota_media'))
            ->groupBy('modos.nombre')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $chart_labels = $simulacros_por_modo->pluck('nombre')->toArray();
        $chart_totales = $simulacros_por_modo->pluck('total')->toArray();
        $chart_notas = $simulacros_por_modo->pluck('nota_media')->toArray();

        //Datos para el grafico voz vs texto
        $por_tipo = Conversacione::join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->select('modos.tipo', DB::raw('COUNT(*) as total'))
            ->groupBy('modos.tipo')
            ->pluck('total', 'modos.tipo');

        $chart_tipo = [
            'voz' => $por_tipo['voz'] ?? 0,
            'texto' => $por_tipo['texto'] ?? 0,
        ];

        //Ranking de top tecnicos
        $top_tecnicos = User::where('rol', 'tecnico')
            ->withCount('conversaciones')
            ->withAvg('conversaciones', 'nota')
            ->having('conversaciones_count', '>', 0)
            ->orderByDesc('conversaciones_avg_nota')
            ->limit(5)
            ->get();

        //Distribucion de notas
        $distribucion_notas = [
            'Insuficiente (<5)' => Conversacione::where('nota', '<', 5)->count(),
            'Suficiente (5-7)' => Conversacione::whereBetween('nota', [5, 6.99])->count(),
            'Notable (7-9)' => Conversacione::whereBetween('nota', [7, 8.99])->count(),
            'Sobresaliente (≥9)' => Conversacione::where('nota', '>=', 9)->count(),
        ];

        //Datos para el grafico de simulacros por dificultad
        $por_dificultad = Conversacione::join('modos', 'conversaciones.modo_id', '=', 'modos.id')
            ->select('modos.dificultad', DB::raw('COUNT(*) as total'))
            ->groupBy('modos.dificultad')
            ->pluck('total', 'modos.dificultad');

        $chart_dificultad = [
            'facil'   => $por_dificultad['facil'] ?? 0,
            'medio'   => $por_dificultad['medio'] ?? 0,
            'dificil' => $por_dificultad['dificil'] ?? 0,
        ];

        //Evolucion global de la nota media de los ultimos 12 meses
        $evolucion_global = Conversacione::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mes, AVG(nota) as nota_media")
            ->groupBy('mes')
            ->orderBy('mes')
            ->limit(12)
            ->get();

        $evolucion_labels = $evolucion_global->pluck('mes')->map(function($m) {
            return Carbon::createFromFormat('Y-m', $m)->translatedFormat('M Y');
        })->toArray();
        $evolucion_notas = $evolucion_global->pluck('nota_media')->map(fn($n) => round($n, 2))->toArray();

        $dashboard_chart_data = [
            'labels' => $chart_labels,
            'totales' => $chart_totales,
            'notas' => $chart_notas,
            'tipo' => $chart_tipo,
            'dificultad' => $chart_dificultad,
            'distribucion' => [
                'labels' => array_keys($distribucion_notas),
                'data' => array_values($distribucion_notas),
            ],
            'evolucion' => [
                'labels' => $evolucion_labels,
                'data' => $evolucion_notas,
            ],
        ];

        return compact(
            'simulacros_este_mes',
            'nota_media_global',
            'tasa_aprobados',
            'tecnicos_activos',
            'asignaciones_pendientes',
            'objetivos_mes',
            'chart_labels',
            'chart_totales',
            'chart_notas',
            'chart_tipo',
            'chart_dificultad',
            'top_tecnicos',
            'distribucion_notas',
            'evolucion_labels',
            'evolucion_notas',
            'dashboard_chart_data'
        );
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\Response
     * Exporta el dashboard a PDF incluyendo capturas de los gráficos
     */
    public static function exportar_dashboard_pdf(Request $request) {
        $data = self::mostrar_dashboard();

        $chartImages = [];
        foreach (['modos', 'tipo', 'distribucion', 'evolucion'] as $key) {
            $valor = $request->input('chart_' . $key);
            if ($valor && str_starts_with($valor, 'data:image')) {
                $chartImages[$key] = $valor;
            }
        }

        return DashboardExportService::exportarPdf($data, $chartImages);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param \Illuminate\Database\Eloquent\Collection|\Illuminate\Support\Collection $objetivos
     * @return void
     * Actualiza los valores actuales de los objetivos mostrados para que no tengan que introducirse manualmente
     */
    private static function autoActualizarValoresObjetivos($objetivos) {
        $mesActual = Carbon::now()->month;
        $anioActual = Carbon::now()->year;

        // Verificar si hay algún objetivo del mes actual
        $tieneObjetivosActuales = false;
        foreach ($objetivos as $obj) {
            if ($obj->mes == $mesActual && $obj->anio == $anioActual) {
                $tieneObjetivosActuales = true;
                break;
            }
        }

        if (!$tieneObjetivosActuales) return;

        $inicioMes = Carbon::now()->startOfMonth();
        $finMes = Carbon::now()->endOfMonth();

        $simulacros = Conversacione::whereBetween('created_at', [$inicioMes, $finMes])->count();
        $notaMedia = round((float) Conversacione::avg('nota') ?? 0, 1);
        
        $totalConv = Conversacione::count();
        $aprobados = Conversacione::where('nota', '>=', 5)->count();
        $tasaAprobados = $totalConv > 0 ? round(($aprobados / $totalConv) * 100, 1) : 0;

        $tecnicosActivos = Conversacione::whereBetween('created_at', [$inicioMes, $finMes])
            ->distinct('usuario_id')
            ->count('usuario_id');

        $asignaciones = Asignacion::where('estado', 'pendiente')->count();

        $valores = [
            'Simulacros Este Mes' => $simulacros,
            'Nota Media Global' => $notaMedia,
            'Tasa de Aprobados' => $tasaAprobados,
            'Técnicos Activos' => $tecnicosActivos,
            'Asignaciones Pendientes' => $asignaciones,
        ];

        foreach ($objetivos as $obj) {
            if ($obj->mes == $mesActual && $obj->anio == $anioActual && isset($valores[$obj->nombre])) {
                $obj->valor = $valores[$obj->nombre];
                if ($obj->isDirty('valor')) {
                    $obj->save();
                }
            }
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return array
     * Devuelve todos los objetivos agrupados/ordenados para la vista de gestión
     */
    public static function mostrar_objetivos(Request $request): array {
        $query = Objetivo::orderBy('anio', 'desc')->orderBy('mes', 'desc');

        //Filtro por mes y año si se envía
        if ($request->filled('mes')) {
            $query->where('mes', $request->mes);
        }
        if ($request->filled('anio')) {
            $query->where('anio', $request->anio);
        }

        $objetivos = $query->get();
        self::autoActualizarValoresObjetivos($objetivos);

        $anios = Objetivo::distinct()->orderBy('anio', 'desc')->pluck('anio'); //Para el selector de año
        $kpis_disponibles = self::getKpisDisponibles();

        return compact('objetivos', 'anios', 'kpis_disponibles');
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return array
     * Devuelve los nombres de los KPIs disponibles para los objetivos
     */
    public static function getKpisDisponibles(): array {
        return [
            'Simulacros Este Mes',
            'Nota Media Global',
            'Tasa de Aprobados',
            'Técnicos Activos',
            'Asignaciones Pendientes',
        ];
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo objetivo
     */
    public static function store_objetivo(Request $request) {
        try {
            //Verificar si ya existe un objetivo para ese KPI en ese mes y año
            $existe = Objetivo::where('nombre', $request->nombre)
                ->where('mes', $request->mes)
                ->where('anio', $request->anio)
                ->exists();

            if ($existe) {
                return redirect()->back()->with('error', 'Ya existe un objetivo para este KPI en este mes y año.');
            }

            Objetivo::create([
                'nombre'   => $request->nombre,
                'objetivo' => $request->objetivo,
                'valor'    => 0, // El valor se calcula automáticamente
                'mes'      => $request->mes,
                'anio'     => $request->anio,
            ]);
            return redirect()->back()->with('success', 'Objetivo creado correctamente.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al crear el objetivo: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @param Objetivo $objetivo
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza un objetivo existente
     */
    public static function update_objetivo(Request $request, Objetivo $objetivo) {
        try {
            //Verificar si ya existe otro objetivo para ese KPI en ese mes y año
            $existe = Objetivo::where('nombre', $request->nombre)
                ->where('mes', $request->mes)
                ->where('anio', $request->anio)
                ->where('id', '!=', $objetivo->id)
                ->exists();

            if ($existe) {
                return redirect()->back()->with('error', 'Ya existe otro objetivo para este KPI en este mes y año.');
            }

            $objetivo->update([
                'nombre'   => $request->nombre,
                'objetivo' => $request->objetivo,
                'mes'      => $request->mes,
                'anio'     => $request->anio,
            ]);
            return redirect()->back()->with('success', 'Objetivo actualizado correctamente.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al actualizar el objetivo: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Objetivo $objetivo
     * @return \Illuminate\Http\RedirectResponse
     * Elimina un objetivo
     */
    public static function destroy_objetivo(Objetivo $objetivo) {
        try {
            $objetivo->delete();
            return redirect()->back()->with('success', 'Objetivo eliminado correctamente.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al eliminar el objetivo: ' . $e->getMessage());
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return array
     */
    public static function ver_usuario_especifico(Request $request) {
        $query = User::withCount('conversaciones') //nº de simulacros realizados
                     ->withAvg('conversaciones', 'nota'); //nota media

        //Filtro por nombre exacto si se ha enviado
        if ($request->filled('nombre')) {
            $query->where('name', $request->nombre);
        }

        $usuarios = $query->orderBy('name')->get();
        $busqueda = $request->nombre ?? '';

        return compact('usuarios', 'busqueda');
    }
}
