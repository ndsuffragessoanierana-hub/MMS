<?php

namespace App\Http\Controllers\Finance;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use App\Models\{LigneBudget, LigneBudgetMensuel, Exercice, TRubrique, Mois};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    // ─────────────────────────────────────────────
    // BUDGET ANNUEL
    // ─────────────────────────────────────────────

    public function annuel(Request $request)
    {
        $exercices  = Exercice::orderByDesc('id_exercice')->get();
        $exerciceId = $request->get('id_exercice', $exercices->first()?->id_exercice);
        $exercice   = Exercice::find($exerciceId);

        $rubriques = TRubrique::with([
                'chapitre',
                'ligneBudgets' => fn($q) => $q->where('id_exercice', $exerciceId)
            ])
            ->where(fn($q) => $q->where('chap_code', 'like', 'A%')->orWhere('chap_code', 'like', 'B%'))
            ->orderBy('chap_code')->orderBy('rubrique_id')->get();

        return view('finances.budget.annuel', compact('exercices', 'exercice', 'rubriques'));
    }

    public function storeAnnuel(Request $request)
    {
        $request->validate([
            'id_exercice' => 'required|exists:exercice,id_exercice',
        ]);

        if ($request->has('lignes')) {
            foreach ($request->lignes as $ligne) {
                if (empty($ligne['rub'])) continue;

                $montant = is_numeric($ligne['montant'] ?? null) ? (float)$ligne['montant'] : 0;

                DB::table('ligne_budget')->updateOrInsert(
                    [
                        'id_exercice'     => $request->id_exercice,
                        'rub_rubrique_id' => (string) $ligne['rub'],
                    ],
                    [
                        'lg_bdg_montant' => $montant,
                        'lg_bdg_numero'  => 0,
                    ]
                );
            }
        }

        return back()->with('success', 'Budget annuel enregistré.');
    }

    // ------------------------------------------------------------------
    // PDF — Budget annuel
    // ------------------------------------------------------------------
    public function exportPdfAnnuel(Request $request)
    {
        $exerciceId = $request->get('id_exercice');
        $exercice   = Exercice::find($exerciceId);

        $rubriques = TRubrique::with([
                'chapitre',
                'ligneBudgets' => fn($q) => $q->where('id_exercice', $exerciceId)
            ])
            ->where(fn($q) => $q->where('chap_code', 'like', 'A%')->orWhere('chap_code', 'like', 'B%'))
            ->orderBy('chap_code')->orderBy('rubrique_id')->get();

        $totalRecettes = 0;
        $totalDepenses = 0;
        foreach ($rubriques as $r) {
            $montant = $r->ligneBudgets->first()?->lg_bdg_montant ?? 0;
            if (str_starts_with($r->chap_code, 'A')) {
                $totalRecettes += $montant;
            } else {
                $totalDepenses += $montant;
            }
        }

        $pdf = Pdf::loadView('pdf.budget_annuel', compact(
            'exercice', 'rubriques', 'totalRecettes', 'totalDepenses'
        ))->setPaper('a4', 'portrait');

        $filename = 'budget_annuel_' . $exerciceId . '.pdf';

        return $pdf->download($filename);
    }

    // ─────────────────────────────────────────────
    // BUDGET MENSUEL
    // ─────────────────────────────────────────────

    public function mensuel(Request $request)
    {
        $exercices  = Exercice::orderByDesc('id_exercice')->get();
        $exerciceId = $request->get('id_exercice', $exercices->first()?->id_exercice);
        $exercice   = Exercice::find($exerciceId);
        $moisListe  = Mois::all();

        $rubriques = TRubrique::with([
                'chapitre',
                'ligneBudgetMensuels' => fn($q) => $q->where('id_exercice', $exerciceId)
            ])
            ->where(fn($q) => $q->where('chap_code', 'like', 'A%')->orWhere('chap_code', 'like', 'B%'))
            ->orderBy('chap_code')->orderBy('rubrique_id')->get();

        return view('finances.budget.mensuel', compact('exercices', 'exercice', 'rubriques', 'moisListe'));
    }

    public function storeMensuel(Request $request)
    {
        $request->validate([
            'id_exercice' => 'required|exists:exercice,id_exercice',
        ]);

        if ($request->has('lignes')) {
            foreach ($request->lignes as $rubId => $moisMontants) {
                if (!is_array($moisMontants)) continue;

                // PHP convertit les clés de tableau numériques ("44") en int :
                // on force la chaîne car rub_rubrique_id est un varchar.
                $rubId = (string) $rubId;

                foreach ($moisMontants as $mois => $montant) {
                    if (!is_numeric($mois)) continue;
                    $montant = is_numeric($montant) && $montant > 0 ? (float)$montant : 0;

                    DB::table('ligne_budget_mensuel')->updateOrInsert(
                        [
                            'id_exercice'     => $request->id_exercice,
                            'rub_rubrique_id' => $rubId,
                            'mois'            => (int) $mois,
                        ],
                        [
                            'lg_bdg_montant' => $montant,
                            'lg_bdg_numero'  => 0,
                        ]
                    );
                }
            }
        }

        return back()->with('success', 'Budget mensuel enregistré.');
    }

    // ------------------------------------------------------------------
    // PDF — Budget mensuel
    // ------------------------------------------------------------------
    public function exportPdfMensuel(Request $request)
    {
        $exerciceId = $request->get('id_exercice');
        $exercice   = Exercice::find($exerciceId);
        $moisListe  = Mois::all();

        $rubriques = TRubrique::with([
                'chapitre',
                'ligneBudgetMensuels' => fn($q) => $q->where('id_exercice', $exerciceId)
            ])
            ->where(fn($q) => $q->where('chap_code', 'like', 'A%')->orWhere('chap_code', 'like', 'B%'))
            ->orderBy('chap_code')->orderBy('rubrique_id')->get();

        $pdf = Pdf::loadView('pdf.budget_mensuel', compact(
            'exercice', 'rubriques', 'moisListe'
        ))->setPaper('a4', 'landscape');

        $filename = 'budget_mensuel_' . $exerciceId . '.pdf';

        return $pdf->download($filename);
    }
}