<?php

namespace App\Http\Controllers\Concerns;

trait ChecksWriteAccess
{
    /**
     * Refuse (403) si l'utilisateur n'a pas le droit « Modifier » sur le menu donné.
     * À appeler au début de store(), update(), destroy()...
     */
    protected function authorizeWrite(string $menuCode): void
    {
        abort_unless(
            auth()->user()?->canWrite($menuCode),
            403,
            'Lecture seule : modification non autorisée.'
        );
    }
}