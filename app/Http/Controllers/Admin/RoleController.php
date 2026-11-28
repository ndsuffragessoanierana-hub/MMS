<?php

// app/Http/Controllers/Admin/RoleController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()  { return view('admin.roles.index', ['roles' => Role::withCount('users','menus')->get()]); }
    public function create() { return view('admin.roles.form', ['role' => new Role]); }

    public function store(Request $r)
    {
        $data = $r->validate(['nom' => 'required|string|max:50|unique:roles,nom', 'description' => 'nullable|string|max:255']);
        $role = Role::create($data);
        return redirect()->route('admin.roles.menus', $role)->with('success', 'Rôle créé : définissez ses menus.');
    }

    public function edit(Role $role) { return view('admin.roles.form', compact('role')); }

    public function update(Request $r, Role $role)
    {
        abort_if($role->systeme, 422, 'Rôle système non modifiable.');
        $data = $r->validate([
            'nom' => ['required','string','max:50', Rule::unique('roles','nom')->ignore($role->id)],
            'description' => 'nullable|string|max:255',
        ]);
        $role->update($data);
        return redirect()->route('admin.roles.index')->with('success', 'Rôle mis à jour.');
    }

    public function destroy(Role $role)
    {
        abort_if($role->systeme, 422, 'Rôle système non supprimable.');
        abort_if($role->users()->exists(), 422, 'Ce rôle est encore affecté à des utilisateurs.');
        $role->delete();
        return back()->with('success', 'Rôle supprimé.');
    }
}