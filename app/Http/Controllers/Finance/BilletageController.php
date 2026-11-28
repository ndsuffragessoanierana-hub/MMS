<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Concerns\ChecksWriteAccess;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BilletageController extends Controller
{
    use ChecksWriteAccess;

    // Liste des coupures avec le nombre saisi pour une écriture donnée
    public function index($j_detail_numero)
    {
        $saisi = DB::table('t_billetage')
            ->where('j_detail_numero', $j_detail_numero)
            ->get()
            ->mapWithKeys(fn ($r) => [(int) round((float) $r->coupure) => (int) $r->nombre]);

        $lignes = collect(config('billetage.coupures'))
            ->map(fn ($libelle, $coupure) => [
                'coupure' => (int) $coupure,
                'libelle' => $libelle,
                'nombre'  => $saisi[(int) $coupure] ?? 0,
            ])
            ->values();

        return response()->json($lignes);
    }

    // Enregistre le billetage complet d'une écriture (remplace l'existant)
    public function store(Request $request, $j_detail_numero)
    {
        // Droit « Modifier » sur le menu Journal (nouveau système de rôles)
        $this->authorizeWrite('journal');

        $detail = DB::table('t_detail_journal')
            ->where('j_detail_numero', $j_detail_numero)
            ->first();

        abort_if(!$detail, 404, 'Écriture introuvable.');

        if (!in_array((string) $detail->rub_rubrique_id, config('billetage.rubriques'), true)) {
            return response()->json([
                'message' => "Cette rubrique n'est pas concernée par le billetage.",
            ], 422);
        }

        $data = $request->validate([
            'lignes'           => 'required|array',
            'lignes.*.coupure' => ['required', 'integer', Rule::in(array_keys(config('billetage.coupures')))],
            'lignes.*.nombre'  => 'required|integer|min:0',
        ]);

        // Une seule ligne par coupure, uniquement celles avec un nombre > 0
        $rows = collect($data['lignes'])
            ->keyBy('coupure')
            ->filter(fn ($l) => (int) $l['nombre'] > 0)
            ->map(fn ($l) => [
                'j_detail_numero' => $j_detail_numero,
                'coupure'         => (int) $l['coupure'],
                'nombre'          => (int) $l['nombre'],
            ])
            ->values()
            ->all();

        DB::transaction(function () use ($j_detail_numero, $rows) {
            DB::table('t_billetage')->where('j_detail_numero', $j_detail_numero)->delete();

            // L'id est généré par le trigger trig_billetage_id
            if ($rows) {
                DB::table('t_billetage')->insert($rows);
            }
        });

        $total = collect($rows)->sum(fn ($r) => $r['coupure'] * $r['nombre']);

        return response()->json([
            'success' => true,
            'message' => 'Billetage enregistré.',
            'total'   => $total,
        ]);
    }
}