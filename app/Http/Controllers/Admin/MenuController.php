<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('parent')->orderBy('ordre')->get();

        return view('admin.menus.index', compact('menus'));
    }

    public function create()
    {
        return view('admin.menus.form', [
            'menu'    => new Menu(['actif' => 1, 'ordre' => 0]),
            'parents' => Menu::whereNull('parent_id')->orderBy('ordre')->get(),
        ]);
    }

    public function store(Request $r)
    {
        Menu::create($this->validated($r));
        $this->forgetAccessCache();

        return redirect()->route('admin.menus.index')->with('success', 'Menu créé.');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.form', [
            'menu'    => $menu,
            'parents' => Menu::whereNull('parent_id')
                             ->where('id', '!=', $menu->id)
                             ->orderBy('ordre')
                             ->get(),
        ]);
    }

    public function update(Request $r, Menu $menu)
    {
        $data = $this->validated($r, $menu);

        // Un menu ne peut pas être son propre parent
        if (!empty($data['parent_id']) && (int) $data['parent_id'] === $menu->id) {
            $data['parent_id'] = null;
        }

        $menu->update($data);
        $this->forgetAccessCache();

        return redirect()->route('admin.menus.index')->with('success', 'Menu mis à jour.');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();
        $this->forgetAccessCache();

        return back()->with('success', 'Menu supprimé.');
    }

    // ───────────────────────── Utilitaires ─────────────────────────

    private function validated(Request $r, ?Menu $menu = null): array
    {
        $data = $r->validate([
            'code'      => ['required', 'alpha_dash', 'max:50', Rule::unique('menus', 'code')->ignore($menu?->id)],
            'libelle'   => 'required|string|max:100',
            'route'     => 'nullable|string|max:150',
            'icone'     => 'nullable|string|max:50',
            'ordre'     => 'nullable|integer',
            'parent_id' => 'nullable|exists:menus,id',
        ]);

        $data['ordre'] = $data['ordre'] ?? 0;
        $data['actif'] = $r->boolean('actif') ? 1 : 0; // smallint 0/1 (compatible pooler Supabase)

        return $data;
    }

    /** Invalide le cache d'accès aux menus de tous les utilisateurs. */
    private function forgetAccessCache(): void
    {
        foreach (User::pluck('id') as $id) {
            Cache::forget("user.{$id}.menus");
        }
    }
}