<?php

namespace App\Http\Controllers;

use App\Services\TecnicoService;
use App\Http\Requests\DynamicRequestValidator;
use App\Models\Conversacione;
use App\Models\Modo;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class TecnicoController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\View\View
     * Muestra la vista de inicio con las asignaciones pendientes
     */
    public function inicio() {
        $asignaciones = TecnicoService::inicio();

        return view('tecnico.inicio', compact('asignaciones'));
    }

    /**
     * @author Rafael Osuna / Alonso Coronado
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Muestra la vista de simulacros con las conversaciones realizadas.
     */
    public function ver_simulacros(DynamicRequestValidator $request) {
        if ($request->ajax()) {
            $user = Auth::user();
            $query = Conversacione::with('modo')->where('usuario_id', $user->id);

            //Filtro por nombre de simulacro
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
                $query->orderBy('conversaciones.created_at', 'DESC');
            }

            return DataTables::of($query)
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
                ->addColumn('simulacro', function($row) {
                    $url = route('transcripcion.mostrar', $row->id);
                    $nombre = $row->modo->nombre;
                    $truncated = strlen($nombre) > 50 ? substr($nombre, 0, 50) . '...' : $nombre;
                    return '
                        <a href="'.$url.'" class="text-[15px] font-[700] text-[#1E293B] hover:text-[#2F80FF] transition-colors flex items-center gap-2" title="'.e($nombre).'">
                            '.e($truncated).'
                            <svg class="w-4 h-4 opacity-0 group-hover:opacity-100 transition-opacity text-[#2F80FF]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        </a>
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
                    $obs = $row->observacion ?? '';
                    $truncated = strlen($obs) > 100 ? substr($obs, 0, 100) . '...' : $obs;
                    return '<span class="text-[14px] font-[500] text-[#64748B] dark:text-gray-400" title="' . e($obs) . '">"' . e($truncated) . '"</span>';
                })
                ->addColumn('fecha', function($row) {
                    return '
                        <div class="text-[14px] font-[600] text-[#1E293B] dark:text-gray-200">
                            ' . $row->created_at->format('d/m/Y') . '
                            <span class="block text-[12px] font-[500] text-[#64748B] mt-0.5">' . $row->created_at->format('H:i') . '</span>
                        </div>
                    ';
                })
                ->rawColumns(['simulacro', 'dificultad', 'nota', 'observacion', 'fecha'])
                ->make(true);
        }

        $data = TecnicoService::ver_simulacros($request);

        return view('tecnico.ver_simulacros', $data);
    }

    public function ver_transcripcion(Request $request) {
        $data = TecnicoService::ver_transcripcion($request);

        return view('tecnico.ver_transcripcion', $data);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View
     * Realiza un simulacro de examen de texto.
     */
    public function realizar_simulacro(DynamicRequestValidator $request) {
        $data = TecnicoService::realizar_simulacro($request);
        
        return view('tecnico.realizar_simulacro', $data);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     * Corrige el simulacro de texto y muestra la nota obtenida
     */
    public function corregir(DynamicRequestValidator $request) {
        $resultado = TecnicoService::corregir($request);

        if ($resultado instanceof RedirectResponse) {
            return $resultado;
        }

        return view('tecnico.realizar_simulacro', $resultado);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Finaliza un simulacro de voz, evalúa la conversación y guarda el resultado
     */
    public function finalizar_voz(DynamicRequestValidator $request) {
        return TecnicoService::finalizar_voz($request);
    }
}