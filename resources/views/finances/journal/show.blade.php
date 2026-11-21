<?php // ===================================================================
// FICHIER : resources/views/finances/journal/show.blade.php
// =================================================================== ?>
{{-- ========== finances/journal/show.blade.php ========== --}}
@extends('layouts.app')
@section('title', 'Journal — ' . $journal->periode)
@section('content')
<div class="container-fluid py-4">

    {{-- En-tête --}}

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div class="d-flex gap-3 align-items-center">
            <a href="{{ route('finances.journals.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1 class="h3 mb-0 text-success">Journal — {{ $journal->periode }}</h1>
                <small class="text-muted">{{ $details->count() }} écriture(s)</small>
            </div>
            <a href="{{ route('finances.journals.pdf', $journal->journal_id) }}"
                class="btn btn-outline-danger btn-sm" target="_blank">
                <i class="bi bi-file-pdf me-1"></i>PDF
            </a>
        </div>
        {{-- Soldes --}}
        <div class="d-flex gap-3">
            <div class="text-center">
                <div class="small text-muted">BNI</div>
                <div class="fw-bold font-monospace">{{ number_format($journal->journal_solde_bni, 0, ',', ' ') }} Ar</div>
            </div>
            <div class="text-center">
                <div class="small text-muted">BRED</div>
                <div class="fw-bold font-monospace">{{ number_format($journal->journal_solde_bfv, 0, ',', ' ') }} Ar</div>
            </div>
            <div class="text-center">
                <div class="small text-muted">Caisse</div>
                <div class="fw-bold font-monospace">{{ number_format($journal->journal_solde_caisse, 0, ',', ' ') }} Ar</div>
            </div>
            <div class="text-center border-start ps-3">
                <div class="small text-muted">Total solde</div>
                <div class="fw-bold text-success font-monospace fs-5">
                    {{ number_format($journal->solde_total, 0, ',', ' ') }} Ar
                </div>
            </div>
        </div>
    </div>

    {{-- Résumé Recettes / Dépenses --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-success shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Total Recettes</div>
                        <div class="fs-4 fw-bold text-success font-monospace">
                            {{ number_format($totalRecettes, 0, ',', ' ') }} Ar
                        </div>
                    </div>
                    <i class="bi bi-arrow-down-circle-fill text-success fs-2 opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-danger shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Total Dépenses</div>
                        <div class="fs-4 fw-bold text-danger font-monospace">
                            {{ number_format($totalDepenses, 0, ',', ' ') }} Ar
                        </div>
                    </div>
                    <i class="bi bi-arrow-up-circle-fill text-danger fs-2 opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            @php $resultat = $totalRecettes - $totalDepenses; @endphp
            <div class="card border-{{ $resultat >= 0 ? 'success' : 'danger' }} shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Résultat du mois</div>
                        <div class="fs-4 fw-bold text-{{ $resultat >= 0 ? 'success' : 'danger' }} font-monospace">
                            {{ ($resultat >= 0 ? '+' : '') . number_format($resultat, 0, ',', ' ') }} Ar
                        </div>
                    </div>
                    <i class="bi bi-{{ $resultat >= 0 ? 'graph-up' : 'graph-down' }}-arrow fs-2 opacity-25
                       text-{{ $resultat >= 0 ? 'success' : 'danger' }}"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Liste des écritures --}}
    @php
        $peutModifierEcriture = auth()->user()->peutModifier();
        $peutSupprimerEcriture = auth()->user()->peutSupprimer();
        $rubriquesBilletage = config('billetage.rubriques');
        $colspanTotal = 9 + ($peutModifierEcriture ? 1 : 0) + ($peutSupprimerEcriture ? 1 : 0);
    @endphp
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-list-ul me-2"></i>Écritures du mois</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" style="table-layout:fixed;">
                    <thead class="table-light">

                        <tr>
                            <th style="width:90px;">Date</th>
                            <th style="width:250px;">Libellé</th>
                            <th style="width:180px;">Rubrique</th>
                            <th style="width:80px;">Chapitre</th>
                            <th style="width:100px;">Mode paiement</th>
                            <th style="width:120px;">Compte</th>
                            <th style="width:120px;" class="text-end">Montant</th>
                            <th style="width:60px;" class="text-center">Versement</th>
                            <th style="width:70px;" class="text-center">Billetage</th>
                            @if($peutModifierEcriture)
                            <th style="width:60px;" class="text-center">Modif.</th>
                            @endif
                            @if($peutSupprimerEcriture)
                            <th style="width:60px;" class="text-center">Suppr.</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @php $currentChap = null; @endphp
                        @forelse($details as $d)
                            {{-- Séparateur de chapitre --}}
                            @if($d->rubrique?->chap_code !== $currentChap)
                                @php $currentChap = $d->rubrique?->chap_code; @endphp
                                <tr class="table-{{ str_starts_with($currentChap ?? '', 'A') ? 'success' : 'danger' }} opacity-75">
                                    <td colspan="{{ $colspanTotal }}" class="fw-bold small py-1">
                                        {{ $d->rubrique?->chapitre?->chap_code }} —
                                        {{ $d->rubrique?->chapitre?->chap_libelle }}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td class="small">{{ $d->j_detail_date->format('d/m/Y') }}</td>
                                <td class="small text-truncate" style="max-width:250px;" title="{{ $d->j_detail_libelle }}">
                                    {{ $d->j_detail_libelle }}
                                </td>
                                <td class="small text-truncate" style="max-width:180px;" title="{{ $d->rubrique?->rubrique_libelle }}">
                                    <code>{{ $d->rub_rubrique_id }}</code>
                                    <span class="text-muted">{{ $d->rubrique?->rubrique_libelle }}</span>
                                </td>
                                <td class="small text-muted">{{ $d->rubrique?->chap_code }}</td>

                                <td class="small">
                                    @if($d->j_detail_mode_paie)
                                        @php
                                            $modesLabels = [
                                                'ESP' => ['label' => 'ESPECE',   'color' => 'secondary'],
                                                'BFV' => ['label' => 'BRED',     'color' => 'danger'],
                                                'BNI' => ['label' => 'BNI',      'color' => 'primary'],
                                                'VIR' => ['label' => 'VIREMENT', 'color' => 'info'],
                                                'MOB' => ['label' => 'MOBILE',   'color' => 'success'],
                                            ];
                                            $mode = $modesLabels[$d->j_detail_mode_paie] ?? ['label' => $d->j_detail_mode_paie, 'color' => 'secondary'];
                                        @endphp
                                        <span class="badge bg-{{ $mode['color'] }}-subtle text-{{ $mode['color'] }} border border-{{ $mode['color'] }}-subtle">
                                            {{ $mode['label'] }}
                                        </span>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $d->compte?->libelle_compte ?? '—' }}</td>
                                <td class="text-end font-monospace fw-semibold
                                    text-{{ str_starts_with($d->rubrique?->chap_code ?? '', 'A') ? 'success' : 'danger' }}">
                                    {{ number_format($d->j_detail_montant, 0, ',', ' ') }} Ar
                                </td>

                                <td class="text-center">
                                    @if($d->rub_rubrique_id == 502 || $d->rubrique?->rubrique_libelle === 'versement_especes')
                                        <button type="button"
                                                class="btn btn-outline-primary btn-sm py-0 px-1 btn-versement"
                                                data-numero="{{ $d->j_detail_numero }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalVersement">
                                            <i class="bi bi-cash-stack"></i>
                                        </button>
                                    @endif
                                </td>

                                <td class="text-center">
                                    @if(in_array((string) $d->rub_rubrique_id, $rubriquesBilletage, true))
                                        <button type="button"
                                                class="btn btn-outline-warning btn-sm py-0 px-1 btn-billetage"
                                                data-numero="{{ $d->j_detail_numero }}"
                                                data-montant="{{ $d->j_detail_montant }}"
                                                data-libelle="{{ $d->j_detail_libelle }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalBilletage"
                                                title="Billetage">
                                            <i class="bi bi-coin"></i>
                                        </button>
                                    @endif
                                </td>

                                @if($peutModifierEcriture)
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm py-0 px-1 btn-edit-ecriture"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditEcriture"
                                            data-numero="{{ $d->j_detail_numero }}"
                                            data-date="{{ $d->j_detail_date->format('Y-m-d') }}"
                                            data-libelle="{{ $d->j_detail_libelle }}"
                                            data-rubrique="{{ $d->rub_rubrique_id }}"
                                            data-mode="{{ $d->j_detail_mode_paie }}"
                                            data-compte="{{ $d->cpt_no_compte }}"
                                            data-montant="{{ $d->j_detail_montant }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </td>
                                @endif

                                @if($peutSupprimerEcriture)
                                <td class="text-center">
                                    <form action="{{ route('finances.ecritures.destroy', $d->j_detail_numero) }}"
                                          method="POST"
                                          onsubmit="return confirm('Supprimer cette écriture ?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm py-0 px-1">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $colspanTotal }}"
                                class="text-center text-muted py-3">
                                Aucune écriture pour ce mois.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($details->count())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="6"></td>
                            <td class="text-end">
                                <div class="text-success font-monospace">
                                    ↓ {{ number_format($totalRecettes, 0, ',', ' ') }} Ar
                                </div>
                                <div class="text-danger font-monospace">
                                    ↑ {{ number_format($totalDepenses, 0, ',', ' ') }} Ar
                                </div>
                            </td>
                            <td colspan="2"></td>
                            @if($peutModifierEcriture)<td></td>@endif
                            @if($peutSupprimerEcriture)<td></td>@endif
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    {{-- Formulaire d'ajout d'écriture --}}
    @if(auth()->user()->peutAjouter())
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <i class="bi bi-plus-circle me-2"></i>Nouvelle écriture
        </div>
        <div class="card-body">
            <form action="{{ route('finances.journals.ecritures.store', $journal->journal_id) }}" method="POST">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold required">Date</label>
                        <input type="date" name="j_detail_date"
                               value="{{ old('j_detail_date', now()->format('Y-m-d')) }}"
                               class="form-control form-control-sm @error('j_detail_date') is-invalid @enderror">
                        @error('j_detail_date')<div class="invalid-feedback small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold required">Libellé</label>
                        <input type="text" name="j_detail_libelle"
                               value="{{ old('j_detail_libelle') }}"
                               class="form-control form-control-sm @error('j_detail_libelle') is-invalid @enderror"
                               placeholder="Description de l'écriture">
                        @error('j_detail_libelle')<div class="invalid-feedback small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold required">Rubrique</label>
                        <select name="rub_rubrique_id" id="addRubrique"
                                class="form-select form-select-sm js-select-search @error('rub_rubrique_id') is-invalid @enderror">
                            <option value="">— Choisir —</option>
                            @foreach($rubriques->groupBy('chap_code') as $chap => $rubs)
                                <optgroup label="{{ $rubs->first()->chapitre?->chap_libelle ?? $chap }}">
                                    @foreach($rubs as $r)
                                        <option value="{{ $r->rubrique_id }}"
                                            {{ old('rub_rubrique_id') == $r->rubrique_id ? 'selected':'' }}>
                                            {{ $r->rubrique_id }} — {{ $r->rubrique_libelle }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('rub_rubrique_id')<div class="invalid-feedback small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small fw-semibold">Mode paiement</label>
                        <select name="j_detail_mode_paie" class="form-select form-select-sm">
                            <option value="">—</option>
                            <option value="ESP" {{ old('j_detail_mode_paie') == 'ESP' ? 'selected':'' }}>ESPECE</option>
                            <option value="BFV" {{ old('j_detail_mode_paie') == 'BFV' ? 'selected':'' }}>BRED</option>
                            <option value="BNI" {{ old('j_detail_mode_paie') == 'BNI' ? 'selected':'' }}>BNI</option>
                            <option value="VIR" {{ old('j_detail_mode_paie') == 'VIR' ? 'selected':'' }}>VIREMENT</option>
                            <option value="MOB" {{ old('j_detail_mode_paie') == 'MOB' ? 'selected':'' }}>MOBILE</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Compte</label>
                        <select name="cpt_no_compte" id="addCompte" class="form-select form-select-sm js-select-search">
                            <option value="">— Aucun —</option>
                            @foreach($comptes as $c)
                                <option value="{{ $c->no_compte }}"
                                    {{ old('cpt_no_compte') == $c->no_compte ? 'selected':'' }}>
                                    {{ $c->no_compte }} — {{ $c->libelle_compte }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold required">Montant (Ar)</label>
                        <input type="number" name="j_detail_montant"
                               value="{{ old('j_detail_montant') }}"
                               step="0.01" min="0"
                               class="form-control form-control-sm text-end @error('j_detail_montant') is-invalid @enderror"
                               placeholder="0">
                        @error('j_detail_montant')<div class="invalid-feedback small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-12 text-end">
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="bi bi-plus-lg me-1"></i>Ajouter l'écriture
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

{{-- Modal Modification Écriture --}}
@if($peutModifierEcriture)
<div class="modal fade" id="modalEditEcriture" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="formEditEcriture" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Modifier l'écriture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold required">Date</label>
                            <input type="date" name="j_detail_date" id="editDate" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-9">
                            <label class="form-label small fw-semibold required">Libellé</label>
                            <input type="text" name="j_detail_libelle" id="editLibelle" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold required">Rubrique</label>
                            <select name="rub_rubrique_id" id="editRubrique" class="form-select form-select-sm js-select-search" required>
                                <option value="">— Choisir —</option>
                                @foreach($rubriques->groupBy('chap_code') as $chap => $rubs)
                                    <optgroup label="{{ $rubs->first()->chapitre?->chap_libelle ?? $chap }}">
                                        @foreach($rubs as $r)
                                            <option value="{{ $r->rubrique_id }}">
                                                {{ $r->rubrique_id }} — {{ $r->rubrique_libelle }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Mode paiement</label>
                            <select name="j_detail_mode_paie" id="editModePaie" class="form-select form-select-sm">
                                <option value="">—</option>
                                <option value="ESP">ESPECE</option>
                                <option value="BFV">BRED</option>
                                <option value="BNI">BNI</option>
                                <option value="VIR">VIREMENT</option>
                                <option value="MOB">MOBILE</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Compte</label>
                            <select name="cpt_no_compte" id="editCompte" class="form-select form-select-sm js-select-search">
                                <option value="">— Aucun —</option>
                                @foreach($comptes as $c)
                                    <option value="{{ $c->no_compte }}">
                                        {{ $c->no_compte }} — {{ $c->libelle_compte }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold required">Montant (Ar)</label>
                            <input type="number" name="j_detail_montant" id="editMontant"
                                   step="0.01" min="0" class="form-control form-control-sm text-end" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal Détail Versement --}}
<div class="modal fade" id="modalVersement" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cash-stack me-2"></i>Détail du versement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Libellé</th>
                            <th class="text-end">Montant</th>
                            <th>Remarque</th>
                            <th style="width:100px;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="versementTableBody">
                        {{-- Rempli dynamiquement en JS --}}
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Total</td>
                            <td class="text-end" id="versementTotal">0 Ar</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>

                <hr>

                <form id="formAddVersement" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Libellé</label>
                        <input type="text" name="libelle" id="versementLibelle" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Montant (Ar)</label>
                        <input type="number" name="montant" id="versementMontant" step="0.01" min="0" class="form-control form-control-sm text-end" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Remarque</label>
                        <input type="text" name="remarque" id="versementRemarque" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="bi bi-plus-lg"></i> Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
{{-- Modal Billetage --}}
<div class="modal fade" id="modalBilletage" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-coin me-2"></i>Billetage</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-2" id="billetageLibelle"></div>
                <table class="table table-sm table-bordered align-middle mb-2">
                    <thead class="table-light">
                        <tr>
                            <th>Coupure</th>
                            <th style="width:140px;" class="text-center">Nombre</th>
                            <th class="text-end">Montant</th>
                        </tr>
                    </thead>
                    <tbody id="billetageTableBody">
                        {{-- Rempli dynamiquement en JS --}}
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="2">Total billetage</td>
                            <td class="text-end" id="billetageTotal">0 Ar</td>
                        </tr>
                        <tr>
                            <td colspan="2" class="small">Montant de l'écriture</td>
                            <td class="text-end small" id="billetageMontantEcriture">0 Ar</td>
                        </tr>
                    </tfoot>
                </table>
                <div id="billetageEcart" class="small"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Fermer</button>
                @if($peutModifierEcriture)
                <button type="button" class="btn btn-success btn-sm" id="btnSaveBilletage">
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
                @endif
            </div>
        </div>
    </div>
</div>
@push('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/styles/choices.min.css">
<style>
    .choices__inner {
        min-height: calc(1.5em + 0.5rem + 2px);
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }

    .choices__list--dropdown,
    .choices__list--dropdown .choices__item,
    .choices__input {
        font-size: 0.8rem;
    }

    .choices__list--dropdown .choices__group .choices__heading {
        font-size: 0.7rem;
    }

    /* Le menu déroulant peut être plus large que le champ, pour éviter les retours à la ligne */
    .choices {
        position: relative;
    }
    .choices__list--dropdown {
        width: max-content;
        min-width: 100%;
        max-width: 420px;
    }

    /* Empêche les coupures au milieu des mots */
    .choices__list--dropdown .choices__item {
        white-space: normal;
        word-break: normal;
        overflow-wrap: normal;
    }
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/choices.js@10.2.0/public/assets/scripts/choices.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Active la recherche sur toutes les listes rubrique/compte
    const searchableSelects = {};
    document.querySelectorAll('.js-select-search').forEach(function (el) {
        searchableSelects[el.id] = new Choices(el, {
            searchEnabled: true,
            shouldSort: false,
            itemSelectText: '',
            placeholder: true,
            searchPlaceholderValue: 'Rechercher...',
            noResultsText: 'Aucun résultat',
        });
    });

    @if($peutModifierEcriture)
    // Gabarit d'URL pour l'update d'une écriture : "__NUM__" est remplacé par le vrai numéro
    const editUrlTemplate = @json(route('finances.ecritures.update', ['detail' => '__NUM__']));

    document.querySelectorAll('.btn-edit-ecriture').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = document.getElementById('formEditEcriture');
            form.action = editUrlTemplate.replace('__NUM__', this.dataset.numero);

            document.getElementById('editDate').value     = this.dataset.date ?? '';
            document.getElementById('editLibelle').value  = this.dataset.libelle ?? '';
            document.getElementById('editModePaie').value = this.dataset.mode ?? '';
            document.getElementById('editMontant').value  = this.dataset.montant ?? '';

            // Pour les selects Choices.js, on passe par leur API plutôt que .value
            if (searchableSelects['editRubrique']) {
                searchableSelects['editRubrique'].setChoiceByValue(this.dataset.rubrique ?? '');
            }
            if (searchableSelects['editCompte']) {
                searchableSelects['editCompte'].setChoiceByValue(this.dataset.compte ?? '');
            }
        });
    });
    @endif
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    let currentNumero = null;

    const modal = document.getElementById('modalVersement');
    const tbody = document.getElementById('versementTableBody');
    const totalEl = document.getElementById('versementTotal');
    const formAdd = document.getElementById('formAddVersement');

    // Ouverture du modal : récupère le numero et charge les lignes
    document.querySelectorAll('.btn-versement').forEach(btn => {
        btn.addEventListener('click', function () {
            currentNumero = this.dataset.numero;
            chargerLignes();
        });
    });

    function formatMontant(val) {
        return new Intl.NumberFormat('fr-FR').format(val) + ' Ar';
    }

    function chargerLignes() {
        fetch(`/finances/versements/${currentNumero}`)
            .then(res => res.json())
            .then(lignes => {
                tbody.innerHTML = '';
                let total = 0;

                lignes.forEach(l => {
                    total += parseFloat(l.montant);
                    tbody.innerHTML += `
                        <tr data-id="${l.id}">
                            <td class="libelle-cell">${l.libelle}</td>
                            <td class="text-end montant-cell">${formatMontant(l.montant)}</td>
                            <td class="remarque-cell">${l.remarque ?? ''}</td>
                            <td class="text-center">
                                <button class="btn btn-outline-secondary btn-sm py-0 px-1 btn-edit-versement"
                                    data-id="${l.id}"
                                    data-libelle="${l.libelle}"
                                    data-montant="${l.montant}"
                                    data-remarque="${l.remarque ?? ''}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-outline-danger btn-sm py-0 px-1 btn-delete-versement"
                                    data-id="${l.id}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });

                totalEl.textContent = formatMontant(total);
                attacherActions();
            });
    }

    function attacherActions() {
        // Suppression
        document.querySelectorAll('.btn-delete-versement').forEach(btn => {
            btn.addEventListener('click', function () {
                if (!confirm('Supprimer cette ligne ?')) return;
                const id = this.dataset.id;

                fetch(`/finances/versements/${currentNumero}/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                })
                .then(res => res.json())
                .then(() => chargerLignes());
            });
        });

        // Édition (remplace la ligne par un formulaire inline)
        document.querySelectorAll('.btn-edit-versement').forEach(btn => {
            btn.addEventListener('click', function () {
                const row = this.closest('tr');
                const id = this.dataset.id;
                const libelle = this.dataset.libelle;
                const montant = this.dataset.montant;
                const remarque = this.dataset.remarque;

                row.innerHTML = `
                    <td><input type="text" class="form-control form-control-sm edit-libelle" value="${libelle}"></td>
                    <td><input type="number" step="0.01" class="form-control form-control-sm text-end edit-montant" value="${montant}"></td>
                    <td><input type="text" class="form-control form-control-sm edit-remarque" value="${remarque}"></td>
                    <td class="text-center">
                        <button class="btn btn-success btn-sm py-0 px-1 btn-save-versement" data-id="${id}">
                            <i class="bi bi-check-lg"></i>
                        </button>
                    </td>
                `;

                row.querySelector('.btn-save-versement').addEventListener('click', function () {
                    const newLibelle = row.querySelector('.edit-libelle').value;
                    const newMontant = row.querySelector('.edit-montant').value;
                    const newRemarque = row.querySelector('.edit-remarque').value;

                    fetch(`/finances/versements/${currentNumero}/${id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            libelle: newLibelle,
                            montant: newMontant,
                            remarque: newRemarque
                        })
                    })
                    .then(res => res.json())
                    .then(() => chargerLignes());
                });
            });
        });
    }

    // Ajout d'une nouvelle ligne
    formAdd.addEventListener('submit', function (e) {
        e.preventDefault();

        const libelle = document.getElementById('versementLibelle').value;
        const montant = document.getElementById('versementMontant').value;
        const remarque = document.getElementById('versementRemarque').value;

        fetch(`/finances/versements/${currentNumero}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ libelle, montant, remarque })
        })
        .then(res => res.json())
        .then(() => {
            formAdd.reset();
            chargerLignes();
        });
    });

    // Reset du modal à la fermeture
    modal.addEventListener('hidden.bs.modal', function () {
        tbody.innerHTML = '';
        totalEl.textContent = '0 Ar';
        formAdd.reset();
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalBilletage');
    if (!modalEl) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const urlTemplate = @json(route('finances.billetages.index', ['j_detail_numero' => '__NUM__']));
    const peutModifier = @json($peutModifierEcriture);

    const tbody = document.getElementById('billetageTableBody');
    const totalEl = document.getElementById('billetageTotal');
    const montantEcritureEl = document.getElementById('billetageMontantEcriture');
    const ecartEl = document.getElementById('billetageEcart');
    const libelleEl = document.getElementById('billetageLibelle');
    const btnSave = document.getElementById('btnSaveBilletage');

    let currentNumero = null;
    let montantEcriture = 0;

    const fmt = v => new Intl.NumberFormat('fr-FR').format(v) + ' Ar';
    const urlFor = n => urlTemplate.replace('__NUM__', n);

    // Ouverture du modal : récupère l'écriture et charge le billetage
    document.querySelectorAll('.btn-billetage').forEach(btn => {
        btn.addEventListener('click', function () {
            currentNumero = this.dataset.numero;
            montantEcriture = parseFloat(this.dataset.montant) || 0;
            libelleEl.textContent = this.dataset.libelle || '';
            montantEcritureEl.textContent = fmt(montantEcriture);
            charger();
        });
    });

    function charger() {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">Chargement…</td></tr>';
        totalEl.textContent = fmt(0);
        ecartEl.innerHTML = '';

        fetch(urlFor(currentNumero), { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(lignes => {
                tbody.innerHTML = '';
                lignes.forEach(l => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td class="fw-semibold">${l.libelle}</td>
                        <td>
                            <input type="number" min="0" step="1" value="${l.nombre}"
                                   class="form-control form-control-sm text-end billetage-nb"
                                   data-coupure="${l.coupure}" ${peutModifier ? '' : 'disabled'}>
                        </td>
                        <td class="text-end font-monospace billetage-montant">0 Ar</td>
                    `;
                    tbody.appendChild(tr);
                });

                tbody.querySelectorAll('.billetage-nb').forEach(input => {
                    input.addEventListener('input', recalculer);
                    input.addEventListener('focus', () => input.select());
                });
                recalculer();
            });
    }

    function recalculer() {
        let total = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const input = tr.querySelector('.billetage-nb');
            if (!input) return;
            const coupure = parseInt(input.dataset.coupure, 10);
            const nombre = Math.max(0, parseInt(input.value, 10) || 0);
            const montant = coupure * nombre;
            total += montant;
            tr.querySelector('.billetage-montant').textContent = fmt(montant);
        });

        totalEl.textContent = fmt(total);

        const ecart = montantEcriture - total;
        if (total === 0) {
            ecartEl.innerHTML = '';
        } else if (Math.abs(ecart) < 0.01) {
            ecartEl.innerHTML = '<span class="badge bg-success-subtle text-success border border-success-subtle">Conforme au montant de l\'écriture</span>';
        } else {
            ecartEl.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Écart avec l\'écriture : ' + fmt(ecart) + '</span>';
        }
    }

    // Enregistrement
    if (btnSave) {
        btnSave.addEventListener('click', function () {
            const lignes = Array.from(tbody.querySelectorAll('.billetage-nb')).map(input => ({
                coupure: parseInt(input.dataset.coupure, 10),
                nombre: Math.max(0, parseInt(input.value, 10) || 0),
            }));

            fetch(urlFor(currentNumero), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ lignes })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || "Erreur lors de l'enregistrement du billetage.");
                return data;
            })
            .then(() => bootstrap.Modal.getOrCreateInstance(modalEl).hide())
            .catch(err => alert(err.message));
        });
    }

    // Reset du modal à la fermeture
    modalEl.addEventListener('hidden.bs.modal', function () {
        tbody.innerHTML = '';
        totalEl.textContent = fmt(0);
        ecartEl.innerHTML = '';
    });
});
</script>
@endpush
@endsection