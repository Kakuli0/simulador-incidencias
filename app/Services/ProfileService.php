<?php

namespace App\Services;

use App\Http\Requests\DynamicRequestValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class ProfileService {

    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return array
     */
    public static function edit(Request $request) {
        //[Devuelve la vista de perfil con el usuario]
        return [
            'user' => $request->user(),
        ];
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function update(DynamicRequestValidator $request) {
        $user = $request->user();

        //[Solo permitimos actualizar si el usuario es administrador]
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
     */
    public static function destroy(DynamicRequestValidator $request) {
        $user = $request->user(); //[Obtiene el usuario logueado]

        Auth::logout(); //[Cierra la sesion]

        $user->delete(); //[Elimina el usuario]

        $request->session()->invalidate(); //[Invalida la sesion]
        $request->session()->regenerateToken(); //[Regenera el token de la sesion]

        return Redirect::to('/'); //[Redirige a la pagina principal]
    }
}
