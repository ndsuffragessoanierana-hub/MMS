<?php

namespace Database\Seeders;

use App\Models\{Menu, Role};
use Illuminate\Database\Seeder;

class RoleMenuSeeder extends Seeder
{
    public function run(): void
    {
        // ── Rôles : on réutilise l'existant (insensible à la casse), sinon on le crée ──
        $findOrCreate = function (string $nom, string $desc, bool $systeme = false): Role {
            return Role::whereRaw('LOWER(nom) = ?', [mb_strtolower($nom)])->first()
                ?? Role::create(['nom' => $nom, 'description' => $desc, 'systeme' => $systeme]);
        };

        $admin        = $findOrCreate('Admin', "Administrateur de l'application", true);
        $consultation = $findOrCreate('CONSULTATION', 'CONSULTATION');
        $comptable    = $findOrCreate('COMPTABLE', 'COMPTABLE');
        $secretariat  = $findOrCreate('SECRETARIAT', 'Pour les saisies');

        // ── Menus : code => [libellé, route, ordre] ──
        $menus = [
            'fideles'      => ['Fidèles',                   'fideles.index',            1],
            'fikambananas' => ['Fikambanana / Vaomiera',    'fikambananas.index',       2],
            'inventaire'   => ['Inventaire & emplacements', 'inventaire.index',        3],
            'agenda'       => ['Agenda',                    'agenda.index',             4],
            'journal'      => ['Livre journal',             'finances.journals.index',  5],
            'rubriques'    => ['Rubriques & chapitres',     'finances.rubriques.index', 6],
            'recap'        => ['Récapitulatifs',            'finances.recap.rubrique',  7],
            'budget'       => ['Budgets',                   'finances.budget.annuel',   8],
        ];
        foreach ($menus as $code => [$lib, $route, $ordre]) {
            Menu::firstOrCreate(['code' => $code], ['libelle' => $lib, 'route' => $route, 'ordre' => $ordre]);
        }

        // ── Droits de départ (true = modification autorisée) ──
        // On ne touche qu'aux rôles qui n'ont encore AUCUN accès, pour ne pas écraser
        // les réglages faits ensuite dans l'écran d'administration.
        $attach = function (Role $role, array $map): void {
            if ($role->menus()->exists()) {
                return;
            }
            $sync = [];
            foreach ($map as $code => $canWrite) {
                $menuId = Menu::where('code', $code)->value('id');
                if ($menuId === null) {
                    throw new \RuntimeException("Menu inconnu dans le seeder : « $code »");
                }
                $sync[$menuId] = ['can_write' => $canWrite];
            }
            $role->menus()->sync($sync);
        };

        // CONSULTATION : tout en lecture seule
        $attach($consultation, [
            'fideles' => false, 'fikambananas' => false, 'inventaire' => false,
            'agenda' => false, 'journal' => false, 'recap' => false, 'budget' => false,
        ]);

        // COMPTABLE : journal, rubriques, récap et budget en écriture ; fidèles en lecture
        $attach($comptable, [
            'journal' => true, 'rubriques' => true, 'recap' => true,
            'budget' => true, 'fideles' => false,
        ]);

        // SECRETARIAT (saisies) : fidèles, fikambanana, agenda et journal en écriture
        $attach($secretariat, [
            'fideles' => true, 'fikambananas' => true, 'agenda' => true,
            'journal' => true, 'recap' => false,
        ]);
    }
}