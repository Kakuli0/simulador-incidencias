<?php

namespace App\Http\Controllers;

use App\Http\Requests\DynamicRequestValidator;
use App\Services\TwoFactorService;

class TwoFactorController extends Controller {
    /**
     * @author Rafael Osuna
     * @return \Illuminate\Contracts\View\View
     * Muestra el formulario de configuración de 2FA.
     */
    public function show() {
        $resultado = TwoFactorService::show();

        return view('profile.two-factor', $resultado);
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Http\RedirectResponse
     * Activa el 2FA definitivamente.
     */
    public function activate(DynamicRequestValidator $request) {
        return TwoFactorService::activate($request);
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Http\RedirectResponse
     * Desactiva el 2FA.
     */
    public function deactivate() {
        return TwoFactorService::deactivate();
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Contracts\View\View
     * Muestra el formulario de verificación de 2FA durante el login.
     */
    public function verifyShow() {
        return TwoFactorService::verifyShow();
    }

    /**
     * @author Rafael Osuna
     * @return \Illuminate\Http\RedirectResponse
     * Gestiona el post de verificación de 2FA durante el login.
     */
    public function verifyPost(DynamicRequestValidator $request) {
        return TwoFactorService::verifyPost($request);
    }
}