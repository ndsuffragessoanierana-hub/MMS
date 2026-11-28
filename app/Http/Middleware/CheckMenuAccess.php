<?php

// =============================================================================
// ECAR Masina Maria Mpanampy — Models Eloquent Laravel
// Copiez chaque classe dans app/Models/ avec le nom de fichier indiqué
// =============================================================================
// app/Http/Middleware/CheckMenuAccess.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckMenuAccess
{
    public function handle(Request $request, Closure $next, string $code)
    {
        $user = $request->user();
        abort_unless($user && $user->actif, 403, 'Compte désactivé.');
        abort_unless($user->canView($code), 403, 'Accès non autorisé.');

        // Méthodes d'écriture : exige can_write
        if (!$request->isMethodSafe()) {
            abort_unless($user->canWrite($code), 403, 'Lecture seule : modification non autorisée.');
        }
        return $next($request);
    }
}