<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FALaravel\Facade as Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class TwoFactorController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\Contracts\View\View
     * Muestra el formulario de configuración de 2FA.
     */
    public function show() {
        $user = Auth::user(); //Obtiene el usuario logueado
        $google2fa_url = null; //URL del código QR
        $secret = null; //Secreto del 2FA

        //Si el usuario tiene un secreto, no hace nada
        if ($user->google2fa_secret) {
            //Ya esta activado
        } else {
            //Comprobamos si tenemos un secreto pendiente en la sesion
            $secret = session('google2fa_secret') ?: Google2FA::generateSecretKey();
            session(['google2fa_secret' => $secret]); //Guarda el secreto en la sesion

            //Genera la URL del codigo QR
            $google2fa_url = Google2FA::getQRCodeUrl(
                config('app.name'), //Nombre de la aplicacion
                $user->email, //Correo del usuario
                $secret //Secreto del 2FA
            );

            //Generamos el codigo QR en formato SVG
            $renderer = new ImageRenderer(
                new RendererStyle(200),
                new SvgImageBackEnd()
            );
            $writer = new Writer($renderer); //Crea el escritor del codigo QR
            $google2fa_url = $writer->writeString($google2fa_url); //Convierte la URL en SVG
        }

        //Devuelve la vista con el usuario, el codigo QR y el secreto
        return view('profile.two-factor', [
            'user' => $user,
            'qr_code' => $google2fa_url,
            'secret' => $secret
        ]);
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Http\RedirectResponse
     * Activa el 2FA definitivamente.
     */
    public function activate(Request $request) {
        $request->validate([
            'one_time_password' => 'required',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user(); //Obtiene el usuario logueado
        $secret = session('google2fa_secret'); //Obtiene el secreto de la sesion

        //Comprueba si el secreto es correcto
        if (Google2FA::verifyKey($secret, $request->one_time_password)) {
            $user->google2fa_secret = $secret; //Guarda el secreto en el usuario
            $user->save(); //Guarda el usuario
            session()->forget('google2fa_secret'); //Elimina el secreto de la sesion
            
            //Redirige a la vista de perfil con el mensaje de exito
            return redirect()->route('profile.edit')->with('status', 'two-factor-enabled'); 
        }

        //Redirige a la vista de perfil con el error
        return back()->withErrors(['one_time_password' => 'El código es incorrecto. Inténtalo de nuevo.']); 
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Http\RedirectResponse
     * Desactiva el 2FA.
     */
    public function deactivate() {
        /** @var \App\Models\User $user */
        $user = Auth::user(); //Obtiene el usuario logueado
        $user->google2fa_secret = null; //Elimina el secreto del usuario
        $user->save(); //Guarda el usuario

        //Redirige a la vista de perfil con el mensaje de exito
        return redirect()->route('profile.edit')->with('status', 'two-factor-disabled');
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Contracts\View\View
     * Muestra el formulario de verificación de 2FA durante el login.
     */
    public function verifyShow() {
        //Si la sesion esta verificada, redirige al dashboard
        if (session(config('google2fa.session_var') . '.auth_passed')) {
            return redirect()->route('dashboard');
        }

        //Devuelve la vista de verificación de 2FA
        return view('auth.2fa-verify');
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Http\RedirectResponse
     * Gestiona el post de verificación de 2FA durante el login.
     */
    public function verifyPost(Request $request) {
        $request->validate([
            'one_time_password' => 'required',
        ]);

        $user = Auth::user(); //Obtiene el usuario logueado

        //Comprueba si el secreto es correcto
        if (Google2FA::verifyKey($user->google2fa_secret, $request->one_time_password)) {
            //Marcamos la sesión como verificada por 2FA
            session([config('google2fa.session_var') . '.auth_passed' => true]);

            //Redirige al dashboard
            return redirect()->intended(route('dashboard', absolute: false));
        }

        //Redirige a la vista de verificación de 2FA con el error
        return back()->withErrors(['one_time_password' => 'El código es incorrecto. Inténtalo de nuevo.']);
    }
}