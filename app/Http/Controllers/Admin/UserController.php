<?php

// app/Http/Controllers/Admin/UserController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Role, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, Hash};
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::with('roles')->orderBy('name')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.users.form', [
            'user'  => new User(['actif' => true]),
            'roles' => Role::orderBy('nom')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'roles'    => 'required|array|min:1',
            'roles.*'  => 'exists:roles,id',
        ]);

        $roleIds = $this->cleanIds($data['roles']);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'actif'    => $r->boolean('actif', true),
            'role'     => $this->legacyRole($roleIds),
        ]);
        $user->roles()->sync($roleIds);

        return redirect()->route('admin.users.index')->with('success', 'Utilisateur créé.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'user'  => $user->load('roles'),
            'roles' => Role::orderBy('nom')->get(),
        ]);
    }

    public function update(Request $r, User $user)
    {
        $data = $r->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'roles'    => 'required|array|min:1',
            'roles.*'  => 'exists:roles,id',
        ]);

        $roleIds = $this->cleanIds($data['roles']);

        $user->fill([
            'name'  => $data['name'],
            'email' => $data['email'],
            'actif' => $r->boolean('actif'),
        ]);
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        // Garde-fou : on ne peut ni se désactiver, ni se retirer son propre accès admin
        if ($user->id === auth()->id()) {
            $user->actif = true;
            $adminId = $this->adminRoleId();
            if ($adminId !== null) {
                $roleIds = $this->cleanIds(array_merge($roleIds, [$adminId]));
            }
        }

        // Synchronise l'ancienne colonne `role` avec le nouveau système
        $user->role = $this->legacyRole($roleIds, $user->role);

        $user->save();
        $user->roles()->sync($roleIds);
        Cache::forget("user.{$user->id}.menus");

        return redirect()->route('admin.users.index')->with('success', 'Utilisateur mis à jour.');
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'Vous ne pouvez pas supprimer votre propre compte.');
        $user->delete();

        return back()->with('success', 'Utilisateur supprimé.');
    }

    // ───────────────────────── Utilitaires ─────────────────────────

    /** ID du rôle admin (nom comparé sans tenir compte de la casse), ou null s'il n'existe pas. */
    private function adminRoleId(): ?int
    {
        $id = Role::whereRaw('LOWER(nom) = ?', ['admin'])->value('id');
        return $id !== null ? (int) $id : null;
    }

    /** Supprime les valeurs vides / nulles et les doublons. */
    private function cleanIds(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn ($v) => $v === null || $v === '' ? null : (int) $v, $ids),
            fn ($v) => $v !== null
        )));
    }

    /**
     * Valeur de l'ancienne colonne `role` (compatibilité avec peutModifier(), etc.) :
     * « admin » si le rôle admin est affecté, sinon on retire « admin » ou on garde l'existant.
     */
    private function legacyRole(array $roleIds, ?string $current = null): string
    {
        $adminId = $this->adminRoleId();
        if ($adminId !== null && in_array($adminId, $roleIds, true)) {
            return 'admin';
        }
        return ($current === null || $current === 'admin') ? 'lecture' : $current;
    }
}