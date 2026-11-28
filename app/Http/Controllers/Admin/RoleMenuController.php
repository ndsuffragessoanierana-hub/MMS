<?php

// app/Http/Controllers/Admin/RoleMenuController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Menu, Role};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RoleMenuController extends Controller
{
    public function edit(Role $role)
    {
        abort_if(strcasecmp($role->nom, 'admin') === 0, 422, "L'admin a accès à tout.");

        $menus  = Menu::with('children')->whereNull('parent_id')->orderBy('ordre')->get();
        $access = $role->menus->pluck('pivot.can_write', 'id')->toArray(); // [menu_id => can_write]

        return view('admin.roles.menus', compact('role', 'menus', 'access'));
    }

    public function update(Request $r, Role $role)
    {
        abort_if(strcasecmp($role->nom, 'admin') === 0, 422, "L'admin a accès à tout.");

        $view  = array_map('intval', $r->input('view', []));
        $write = array_map('intval', $r->input('write', []));

        $sync = [];
        foreach ($view as $id) {
            $sync[$id] = ['can_write' => in_array($id, $write, true)];
        }
        $role->menus()->sync($sync);

        // Invalide le cache des utilisateurs de ce rôle
        foreach ($role->users()->pluck('users.id') as $uid) {
            Cache::forget("user.$uid.menus");
        }

        return redirect()->route('admin.roles.index')->with('success', 'Accès du rôle enregistrés.');
    }
}