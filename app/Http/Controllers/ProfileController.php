<?php

namespace App\Http\Controllers;

use App\Http\Requests\DynamicRequestValidator;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller {
    /**
     * @author Rafael Osuna
     * @param Request $request
     * @return \Illuminate\Contracts\View\View
     * Muestra el formulario de perfil del usuario.
     */
    public function edit(Request $request): View {
        $resultado = ProfileService::edit($request);

        return view('profile.edit', $resultado);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Actualiza la información del perfil del usuario.
     */
    public function update(DynamicRequestValidator $request): RedirectResponse {
        return ProfileService::update($request);
    }

    /**
     * @author Rafael Osuna
     * @param DynamicRequestValidator $request
     * @return \Illuminate\Http\RedirectResponse
     * Elimina la cuenta del usuario.
     */
    public function destroy(DynamicRequestValidator $request): RedirectResponse {
        return ProfileService::destroy($request);
    }
}