<?php

namespace App\Http\Controllers;

use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return \Illuminate\Contracts\View\View
     * Muestra el formulario de perfil del usuario.
     */
    public function edit(Request $request): View {
        //Devuelve la vista de perfil con el usuario
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza la información del perfil del usuario.
     */
    public function update(DynamicRequestValidator $request): RedirectResponse {
        $user = $request->user();

        //Solo permitimos actualizar si el usuario es administrador
        if ($user->rol === 'admin') {
            $user->fill($request->validated());

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Elimina la cuenta del usuario.
     */
    public function destroy(DynamicRequestValidator $request): RedirectResponse {
        $user = $request->user(); //Obtiene el usuario logueado

        Auth::logout(); //Cierra la sesion

        $user->delete(); //Elimina el usuario

        $request->session()->invalidate(); //Invalida la sesion
        $request->session()->regenerateToken(); //Regenera el token de la sesion

        return Redirect::to('/'); //Redirige a la pagina principal
    }
}