<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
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
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza la información del perfil del usuario.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse {
        $request->user()->fill($request->validated()); //Rellena el usuario con los datos validados

        if ($request->user()->isDirty('email')) { //Comprueba si el correo ha cambiado
            $request->user()->email_verified_at = null; //Establece la fecha de verificación a null
        }

        $request->user()->save(); //Guarda el usuario

        //Redirige a la vista de perfil con el mensaje de exito
        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * @return \Illuminate\Http\RedirectResponse
     * Elimina la cuenta del usuario.
     */
    public function destroy(Request $request): RedirectResponse {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user(); //Obtiene el usuario logueado

        Auth::logout(); //Cierra la sesion

        $user->delete(); //Elimina el usuario

        $request->session()->invalidate(); //Invalida la sesion
        $request->session()->regenerateToken(); //Regenera el token de la sesion

        return Redirect::to('/'); //Redirige a la pagina principal
    }
}