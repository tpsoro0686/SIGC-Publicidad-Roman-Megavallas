<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Deja pasar a quien puede vender: Administrador Sistema, Ejecutivo, o administrador/dueño marcado como "también ejecutivo". */
class EnsureVende
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! $usuario->vende()) {

            return response()->json([
                'message' => 'No tenés permisos para realizar esta accion.',
            ], 403);

        }

        return $next($request);
    }
}
