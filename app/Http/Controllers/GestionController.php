<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pdf;
use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\Request;
use App\Models\Modo;
use Exception;

use App\Services\GestionService;
use App\Services\PromptService;

class GestionController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la página de inicio de la gestión de simulacros.
     */
    public function inicio() {
        $modos = GestionService::inicio();
        return view('gestion.inicio', compact('modos'));
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra todos los simulacros realizados con opción a filtrar.
     */
    public function ver_simulacros(Request $request) {
        if ($request->ajax()) {
            $query = \App\Models\Conversacione::with(['user', 'modo']);

            //Filtro por nombre de tecnico
            if ($request->filled('nombre_tecnico')) {
                $query->whereHas('user', function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%' . $request->nombre_tecnico . '%');
                });
            }

            //Filtro por nombre de simulacro
            if ($request->filled('nombre_simulacro')) {
                $query->whereHas('modo', function ($q) use ($request) {
                    $q->where('nombre', 'LIKE', '%' . $request->nombre_simulacro . '%');
                });
            }

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addColumn('tecnico', function($row) {
                    return '<div class="flex items-center gap-4"><span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">' . $row->user->name . '</span></div>';
                })
                ->addColumn('simulacro', function($row) {
                    $url = route('gestion.transcripcion_mostrar', $row->id);
                    $tipo = strtoupper($row->modo->tipo);
                    return '
                        <a href="'.$url.'" class="text-[15px] font-[700] text-[#1E293B] hover:text-[#2F80FF] transition-colors flex items-center gap-2">
                            '.$row->modo->nombre.'
                            <svg class="w-4 h-4 opacity-0 group-hover:opacity-100 transition-opacity text-[#2F80FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        </a>
                        <span class="text-[12px] font-[600] text-[#64748B] block mt-1 uppercase tracking-[.5px]">'.$tipo.'</span>
                    ';
                })
                ->addColumn('dificultad', function($row) {
                    $colorClass = '';
                    if ($row->modo->dificultad === 'facil') $colorClass = 'bg-[#16A34A]/10 text-[#16A34A]';
                    if ($row->modo->dificultad === 'medio') $colorClass = 'bg-[#F4B400]/10 text-[#F4B400]';
                    if ($row->modo->dificultad === 'dificil') $colorClass = 'bg-[#EF4444]/10 text-[#EF4444]';
                    
                    return '<span class="px-4 py-1.5 rounded-full text-[11px] font-[800] uppercase tracking-wider '.$colorClass.'">' . $row->modo->dificultad . '</span>';
                })
                ->addColumn('nota', function($row) {
                    $notaFormat = number_format($row->nota, 1);
                    $textClass = $row->nota >= 5 ? 'text-[#1E293B] dark:text-gray-200' : 'text-[#EF4444]';
                    $bgClass = $row->nota >= 5 ? 'bg-[#2F80FF]' : 'bg-[#EF4444]';
                    $width = $row->nota * 10;
                    
                    return '
                        <div class="flex items-center gap-3">
                            <span class="text-[20px] font-[800] '.$textClass.'">'.$notaFormat.'</span>
                            <div class="w-16 h-2 bg-[#E7EAF0] dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full rounded-full '.$bgClass.'" style="width: '.$width.'%"></div>
                            </div>
                        </div>
                    ';
                })
                ->addColumn('observacion', function($row) {
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">"' . \Illuminate\Support\Str::limit($row->observacion, 40) . '"</span>';
                })
                ->addColumn('fecha', function($row) {
                    return '
                        <div class="text-[14px] font-[600] text-[#1E293B] dark:text-gray-200">
                            ' . $row->created_at->format('d/m/Y') . '
                            <span class="block text-[12px] font-[500] text-[#64748B] mt-0.5">' . $row->created_at->format('H:i') . '</span>
                        </div>
                    ';
                })
                ->rawColumns(['tecnico', 'simulacro', 'dificultad', 'nota', 'observacion', 'fecha'])
                ->make(true);
        }

        $data = GestionService::ver_simulacros($request);
        return view('gestion.ver_simulacros', $data);
    }

    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra la transcripción de un simulacro.
     */
    public function ver_transcripcion(Request $request) {
        $data = GestionService::ver_transcripcion($request);
        return view('gestion.ver_transcripcion', $data);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Http\JsonResponse
     * Muestra los modos de simulacro activos y permite filtrar por dificultad
     */
    public function configurar_simulacros(Request $request) {
        $data = GestionService::configurar_simulacros($request);
        
        // Si es AJAX, retorna JSON con HTML de tarjetas y paginación
        if ($request->wantsJson() || $request->ajax()) {
            $dificultad = $request->query('dificultad', '');
            
            return response()->json([
                'html' => view('partials.modos-grid', ['modos' => $data['modos']])->render(),
                'pagination' => (string) $data['modos']->appends(request()->query())->render()
            ]);
        }
        
        return view('gestion.configurar_simulacros', $data);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     * Almacena un nuevo modo de simulacro
     */
    public function store_modo(DynamicRequestValidator $request) {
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
                    $parser = new \Smalot\PdfParser\Parser();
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
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     * Elimina un modo de simulacro
     */
    public function destroy_modo(Modo $modo) {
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
     * @return \Illuminate\Http\JsonResponse
     * Obtiene un modo de simulacro por su ID
     */
    public function get_modo(Modo $modo) {
        $resultado = GestionService::get_modo($modo);
        return response()->json($resultado);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     * Genera un prompt para un modo de simulacro
     */
    public function generar_prompt(Request $request) {
        return GestionService::generar_prompt($request);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @return \Illuminate\View\View
     * Muestra la vista de crear usuarios
     */
    public function crear_usuarios(Request $request) {
        if ($request->ajax()) {
            $query = \App\Models\User::query();
            
            return \Yajra\DataTables\Facades\DataTables::of($query)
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
                    
                    if ($row->id !== \Illuminate\Support\Facades\Auth::id()) {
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

        $usuarios = collect(); // Para la vista inicial devolvemos empty collection
        return view('gestion.crear_usuarios', compact('usuarios'));
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena un nuevo usuario
     */
    public function store_usuarios(DynamicRequestValidator $request) {
        return GestionService::store_usuarios($request);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param DynamicRequestValidator $request
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza un usuario existente
     */
    public function update_usuarios(DynamicRequestValidator $request, User $user) {
        return GestionService::update_usuarios($request, $user);
    }

    /**
     * @author Alonso Coronado Alcalde
     * @param User $user
     * @return \Illuminate\Http\RedirectResponse
     * Elimina un usuario
     */
    public function destroy_usuarios(User $user) {
        return GestionService::destroy_usuarios($user);
    }

    /**
     * @author Rafael Angel
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * Busca usuarios por nombre
     */
    public function buscar_usuarios(Request $request) {
        $resultado = GestionService::buscar_usuarios($request);
        return response()->json($resultado);
    }

    /**
     * @author Rafael Angel
     * @return \Illuminate\View\View
     * Asigna un simulacro a un usuario
     */
    public function asignarSimulacro(Request $request) {
        $data = GestionService::asignarSimulacro($request);
        return view('gestion.asignarSimulacro', $data);
    }

    /**
     * @author Rafael Angel
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena una asignación de simulacro
     */
    public function store_asignacion(DynamicRequestValidator $request) {
        return GestionService::store_asignacion($request);
    }

    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param Request $request
     * @return \Illuminate\View\View
     * Muestra la vista de simulacro para realizar el simulacro seleccionado en el inicio de gestión.
     */
    public function realizar_simulacro(Request $request) {
        $data = GestionService::realizar_simulacro($request);
        return view('gestion.realizar_simulacro', $data);
    }

    /**
     * @author Rafael Osuna / Adaptado para Gestión
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     * Corrige el examen de tipo texto, calcula la nota y guarda el resultado.
     */
    public function corregir_simulacro(DynamicRequestValidator $request) {
        $resultado = GestionService::corregir_simulacro($request);

        if ($resultado instanceof \Illuminate\Http\RedirectResponse) {
            return $resultado;
        }

        return view('gestion.realizar_simulacro', $resultado);
    }

    /**
     * @author Rafael Osuna
     * @param Request $request
     * Finaliza un simulacro de voz, solicita evaluación a la IA y guarda resultados.
     */
    public function finalizar_voz(Request $request) {
        return GestionService::finalizar_voz($request);
    }

    public function subirPDF(Request $request) {
        if ($request->ajax()) {
            $query = \App\Models\Pdf::query();

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->addColumn('nombre', function($row) {
                    return '<span class="text-[15px] font-[700] text-[#1E293B] dark:text-gray-200">' . $row->nombre . '</span>';
                })
                ->addColumn('contenido', function($row) {
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400">' . \Illuminate\Support\Str::limit($row->contenido, 120) . '</span>';
                })
                ->addColumn('acciones', function($row) {
                    $jsonPdf = htmlspecialchars(json_encode(['id' => $row->id, 'nombre' => $row->nombre]), ENT_QUOTES, 'UTF-8');
                    $html = '<div class="flex gap-3">';
                    $html .= '<button type="button" onclick="editPdf('.$jsonPdf.')" class="text-[#2F80FF] hover:text-[#1E40AF] transition-colors" title="Editar"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>';
                    
                    $html .= '<form action="'.route('gestion.destroyPDF', $row->id).'" method="POST" class="inline" onsubmit="return confirm(\'¿Estás seguro de que quieres eliminar este PDF?\')">';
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

        $pdfs = collect();
        return view('gestion.subirpdf', compact('pdfs'));
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Almacena el contenido de un PDF en la tabla pdfs como texto.
     */
    public function storePDF(DynamicRequestValidator $request) {
        return GestionService::storePDF($request);
    }

    /**
     * @author GitHub Copilot
     * @param DynamicRequestValidator $request
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePDF(DynamicRequestValidator $request, Pdf $pdf) {
        return GestionService::updatePDF($request, $pdf);
    }

    /**
     * @author GitHub Copilot
     * @param Pdf $pdf
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyPDF(Pdf $pdf) {
        $pdf->delete();
        return redirect()->route('gestion.subirPDF')->with('success', 'PDF eliminado correctamente.');
    }
}