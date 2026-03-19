<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FALaravel\Facade as Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class TwoFactorController extends Controller
{
    /**
     * Muestra el formulario de configuración de 2FA.
     */
    public function show(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $google2fa_url = null;
        $secret = null;

        if ($user->google2fa_secret) {
            // Ya está activado
        } else {
            // Comprobamos si tenemos un secreto pendiente en la sesión
            $secret = session('google2fa_secret') ?: Google2FA::generateSecretKey();
            session(['google2fa_secret' => $secret]);

            $google2fa_url = Google2FA::getQRCodeUrl(
                config('app.name'),
                $user->email,
                $secret
            );

            // Generamos el código QR en formato SVG
            $renderer = new ImageRenderer(
                new RendererStyle(200),
                new SvgImageBackEnd()
            );
            $writer = new Writer($renderer);
            $google2fa_url = $writer->writeString($google2fa_url);
        }

        return view('profile.two-factor', [
            'user' => $user,
            'qr_code' => $google2fa_url,
            'secret' => $secret
        ]);
    }

    /**
     * Activa el 2FA definitivamente.
     */
    public function activate(Request $request)
    {
        $request->validate([
            'one_time_password' => 'required',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $secret = session('google2fa_secret');

        if (Google2FA::verifyKey($secret, $request->one_time_password)) {
            $user->google2fa_secret = $secret;
            $user->save();
            session()->forget('google2fa_secret');

            return redirect()->route('profile.edit')->with('status', 'two-factor-enabled');
        }

        return back()->withErrors(['one_time_password' => 'El código es incorrecto. Inténtalo de nuevo.']);
    }

    /**
     * Desactiva el 2FA.
     */
    public function deactivate(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->google2fa_secret = null;
        $user->save();

        return redirect()->route('profile.edit')->with('status', 'two-factor-disabled');
    }

    /**
     * Muestra el formulario de verificación de 2FA durante el login.
     */
    public function verifyShow()
    {
        if (session(config('google2fa.session_var') . '.auth_passed')) {
            return redirect()->route('dashboard');
        }

        return view('auth.2fa-verify');
    }

    /**
     * Gestiona el post de verificación de 2FA durante el login.
     */
    public function verifyPost(Request $request)
    {
        $request->validate([
            'one_time_password' => 'required',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (Google2FA::verifyKey($user->google2fa_secret, $request->one_time_password)) {
            // Marcamos la sesión como verificada por 2FA
            session([config('google2fa.session_var') . '.auth_passed' => true]);

            return redirect()->intended(route('dashboard', absolute: false));
        }

        return back()->withErrors(['one_time_password' => 'El código es incorrecto. Inténtalo de nuevo.']);
    }
}
