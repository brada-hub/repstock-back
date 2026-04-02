<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Superadmin bypasses restrictions
        if ($user && $user->role === 'superadmin') {
            return $next($request);
        }

        // Only enforce limits for data-modifying requests
        if ($request->isMethod('GET') || $request->isMethod('HEAD') || $request->isMethod('OPTIONS')) {
            return $next($request);
        }

        $tenant = $user->tenant;

        if (!$tenant) {
            return response()->json(['message' => 'Sin tenant asociado.'], 403);
        }

        // If it's a Basic plan, allow modifications (limits are checked in controllers)
        if ($tenant->plan === 'basic') {
            return $next($request);
        }

        // If it's a Pro plan, check if they have a valid subscription or trial
        if ($tenant->plan === 'pro') {
            if ($tenant->hasValidSubscription()) {
                return $next($request);
            } else {
                return response()->json([
                    'message' => 'Tu prueba gratuita del Plan Pro ha expirado. Estás en modo Lectura. Renueva o pasa al plan Básico.'
                ], 403);
            }
        }

        return $next($request);
    }
}
