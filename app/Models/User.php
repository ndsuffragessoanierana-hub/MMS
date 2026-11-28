<?php

// =============================================================================
// ECAR Masina Maria Mpanampy — Model User
// FICHIER : app/Models/User.php
// =============================================================================

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\{HasMany, BelongsToMany};
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'actif'];
    protected $hidden   = ['password', 'remember_token'];
    protected $casts    = [
        'email_verified_at' => 'datetime',
        'actif'             => 'boolean',
    ];

    // =========================================================================
    // ANCIEN SYSTÈME (colonne `role`) — miroir des ACL APEX
    // Conservé temporairement pour ne pas casser le code existant.
    // =========================================================================
    const ROLES = ['lecture', 'modif', 'ajout', 'suppr', 'admin'];

    public function peutLire():      bool { return true; }
    public function peutModifier():  bool { return in_array($this->role, ['modif', 'ajout', 'suppr', 'admin']); }
    public function peutAjouter():   bool { return in_array($this->role, ['ajout', 'suppr', 'admin']); }
    public function peutSupprimer(): bool { return in_array($this->role, ['suppr', 'admin']); }
    public function estAdmin():       bool { return $this->role === 'admin' || $this->isAdmin(); }

    // =========================================================================
    // NOUVEAU SYSTÈME : rôles, menus et pages
    // =========================================================================

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole(string $nom): bool
    {
        return $this->roles->contains(fn ($r) => strcasecmp($r->nom, $nom) === 0);
    }

    /**
     * Admin du nouveau système.
     * Transition : un utilisateur dont l'ancienne colonne `role` vaut « admin »
     * reste admin, ce qui évite de se retrouver bloqué hors de l'Administration.
     * À retirer (garder seulement hasRole('admin')) une fois la migration terminée.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin') || $this->role === 'admin';
    }

    /**
     * Accès aux menus de l'utilisateur : [code => can_write]
     */
    public function menuAccess(): array
    {
        return Cache::remember("user.{$this->id}.menus", 300, function () {
            $roleIds = $this->roles->pluck('id');
            $out = [];

            $menus = Menu::where('actif', true)
                ->whereHas('roles', fn($q) => $q->whereIn('roles.id', $roleIds))
                ->with(['roles' => fn($q) => $q->whereIn('roles.id', $roleIds)])
                ->get();

            foreach ($menus as $m) {
                $out[$m->code] = $m->roles->contains(fn($r) => (bool) $r->pivot->can_write);
            }

            return $out;
        });
    }

    public function canView(string $code): bool
    {
        return $this->isAdmin() || array_key_exists($code, $this->menuAccess());
    }

    public function canWrite(string $code): bool
    {
        return $this->isAdmin() || ($this->menuAccess()[$code] ?? false);
    }

    // =========================================================================
    // Relations métier
    // =========================================================================
    public function journals(): HasMany  { return $this->hasMany(TJournal::class, 'user_id'); }
    public function rubriques(): HasMany { return $this->hasMany(TRubrique::class, 'user_id'); }
}