<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Enforce2FaSetup
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        // Check if user is authenticated and hasn't completed 2FA setup
        if ($user && !$user->two_factor_setup_completed) {
            // Exclude the routes used for 2FA setup and logout to prevent redirect loops
            if (!$request->routeIs('2fa.show', '2fa.activate', 'logout')) {
                return redirect()->route('2fa.show');
            }
        }

        return $next($request);
    }
}
