<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo entran al panel las cuentas activas con un rol asignado. Si una
 * cuenta se desactiva o pierde su rol con la sesión abierta, se cierra.
 */
class EnsurePanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if (! $user->canAccessPanel()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['email' => 'Tu cuenta no tiene acceso al panel. Consulta con un administrador.']);
        }

        return $next($request);
    }
}
