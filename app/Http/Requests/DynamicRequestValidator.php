<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use App\Models\Pdf;

class DynamicRequestValidator extends FormRequest {
    /**
     * @return bool
     * @author Alonso Coronado Alcalde
     * @description Determina si la petición está autorizada.
     */
    public function authorize(): bool {
        return true;
    }

    /**
     * @return array
     * @author Alonso Coronado Alcalde
     * @description Define las reglas de validación para cada ruta del simulador.
     */
    public function rules(): array {
        $routeName = $this->route()->getName(); 
        $userId = Auth::id(); 

        switch ($routeName) {
            //GESTIÓN DE USUARIOS (ADMIN) 
            case 'gestion.store_usuarios':
                return [
                    'name' => 'required|string|max:255',
                    'email' => 'required|string|email|max:255|unique:users,email',
                    'password' => 'required|string|min:8',
                    'rol' => 'required|in:tecnico,jefe_tecnico,admin',
                ];

            case 'gestion.update_usuarios':
                $targetUserId = $this->route('user'); //En Laravel Breeze suele ser el nombre del parámetro
                return [
                    'name' => 'required|string|max:255',
                    'email' => 'required|string|email|max:255|unique:users,email,' . ($targetUserId->id ?? $targetUserId),
                    'rol' => 'required|in:tecnico,jefe_tecnico,admin',
                ];

            //CONFIGURACIÓN DE SIMULACROS 
            case 'gestion.modos.store':
                return [
                    'nombre' => 'required|string|max:255',
                    'descripcion' => 'required|string|max:500',
                    'dificultad' => 'required|in:facil,medio,dificil',
                    'tipo' => 'required|in:voz,texto',
                    'prompt' => 'required_if:tipo,voz|string|nullable',
                    'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
                    'pdf_db_id' => 'nullable|exists:pdfs,id',
                    'extra_text' => 'nullable|string',
                    'datos_extras' => 'nullable|string',
                ];

            case 'gestion.storePDF':
                return [
                    'nombrePDF' => 'required|string|max:255|unique:pdfs,nombre',
                    'pdf_file' => 'required|file|mimes:pdf|max:20480',
                ];

            case 'gestion.updatePDF':
                $pdfRoute = $this->route('pdf');
                $pdfId = $pdfRoute instanceof Pdf ? $pdfRoute->id : $pdfRoute;
                return [
                    'nombrePDF' => 'required|string|max:255|unique:pdfs,nombre,' . $pdfId,
                    'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
                ];

            //ASIGNACIONES 
            case 'gestion.store_asignacion':
                return [
                    'tecnicos' => 'required|array|min:1',
                    'tecnicos.*' => 'exists:users,id',
                    'modos' => 'required|array|min:1',
                    'modos.*' => 'exists:modos,id',
                ];

            //SIMULACIONES (TÉCNICO / GESTIÓN) 
            case 'tecnico.corregir_simulacro':
            case 'gestion.corregir_simulacro':
                return [
                    'modo_id' => 'required|exists:modos,id',
                    'examen' => 'required|string', 
                    'respuestas' => 'required|array',
                ];

            case 'tecnico.finalizar_voz':
            case 'gestion.finalizar_voz':
                return [
                    'modo_id' => 'required|exists:modos,id',
                    'history' => 'nullable|string', 
                ];

            case 'speech.transcribe':
                return [
                    'text' => 'nullable|string',
                    'modo_id' => 'required|exists:modos,id',
                    'history' => 'nullable|string',
                ];

            //PERFIL Y SEGURIDAD 
            case 'profile.update':
                return [
                    'name' => 'required|string|max:255',
                    'email' => 'required|string|email|max:255|unique:users,email,' . $userId,
                ];
            case 'profile.destroy':
                return [
                    'password' => 'required|current_password',
                ];
            case '2fa.activate':
            case '2fa.verify':
                return [
                    'one_time_password' => 'required|string',
                ];

            default:
                return [];
        }
    }

    /**
     * @return array
     * @author Alonso Coronado Alcalde
     * @description Mensajes de error personalizados.
     */
    public function messages(): array {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'required_if' => 'El campo :attribute es obligatorio para este tipo de simulacro.',
            'string' => 'El campo :attribute debe ser texto.',
            'email' => 'Introduce un correo electrónico válido.',
            'unique' => 'Este :attribute ya está registrado.',
            'min' => 'El campo :attribute debe tener al menos :min caracteres.',
            'max' => 'El campo :attribute es demasiado largo.',
            'in' => 'El valor seleccionado para :attribute no es válido.',
            'exists' => 'El :attribute seleccionado no existe en el sistema.',
            'file' => 'Debes subir un archivo válido.',
            'mimes' => 'Solo se permiten archivos de tipo :values.',
            
            //Atributos
            'name' => 'nombre',
            'password' => 'contraseña',
            'rol' => 'rol de usuario',
            'one_time_password' => 'código de verificación',
            'nombrePDF' => 'nombre de PDF',
        ];
    }

    protected function failedValidation(Validator $validator) {
        throw new ValidationException($validator);
    }
}
