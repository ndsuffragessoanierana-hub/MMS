<?php

// =============================================================================
// ECAR Masina Maria Mpanampy — Models Eloquent Laravel
// Copiez chaque classe dans app/Models/ avec le nom de fichier indiqué
// =============================================================================

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{HasMany, BelongsTo, BelongsToMany};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

// =============================================================================
// FICHIER : app/Models/TJournal.php
// =============================================================================
class TJournal extends Model
{
    protected $table      = 't_journal';         // ← singulier
    protected $primaryKey = 'journal_id';
    protected $fillable   = [
        'journal_mois', 'journal_annee',
        'journal_solde_bni', 'journal_solde_bfv', 'journal_solde_caisse',
        'user_id',
    ];
    protected $casts = [
        'journal_solde_bni'    => 'decimal:2',
        'journal_solde_bfv'    => 'decimal:2',
        'journal_solde_caisse' => 'decimal:2',
    ];

    public function scopeAnnee(Builder $q, int $annee): Builder  { return $q->where('journal_annee', $annee); }
    public function scopeMois(Builder $q, int $mois): Builder    { return $q->where('journal_mois', $mois); }
    public function scopeDernier(Builder $q): Builder            { return $q->orderByDesc('journal_id')->limit(1); }

    public $timestamps = false;

    // -------------------------------------------------------------------------
    // Journal du mois d'une date : retrouvé, ou créé automatiquement
    // -------------------------------------------------------------------------
    public static function pourDate($date, ?int $userId = null): self
    {
        $date  = Carbon::parse($date);
        $mois  = (int) $date->month;
        $annee = (int) $date->year;

        $existant = static::where('journal_annee', $annee)
            ->where('journal_mois', $mois)
            ->first();

        if ($existant) {
            return $existant;
        }

        return DB::transaction(function () use ($mois, $annee, $userId) {
            // Verrou : deux saisies simultanées ne créent pas le mois deux fois
            DB::select('SELECT pg_advisory_xact_lock(?)', [$annee * 100 + $mois]);

            $existant = static::where('journal_annee', $annee)
                ->where('journal_mois', $mois)
                ->first();

            if ($existant) {
                return $existant;
            }

            $soldes = static::soldesOuverture($annee, $mois);

            return static::create([
                'journal_mois'         => $mois,
                'journal_annee'        => $annee,
                'journal_solde_bni'    => $soldes['bni'],
                'journal_solde_bfv'    => $soldes['bfv'],
                'journal_solde_caisse' => $soldes['caisse'],
                'user_id'              => $userId ?? auth()->id(),
            ]);
        });
    }

    // Soldes d'ouverture = soldes actuels du dernier journal précédent
    // (journal_solde_* est tenu à jour par JournalSoldeService à chaque écriture).
    protected static function soldesOuverture(int $annee, int $mois): array
    {
        $precedent = static::where(function ($q) use ($annee, $mois) {
                $q->where('journal_annee', '<', $annee)
                  ->orWhere(function ($q2) use ($annee, $mois) {
                      $q2->where('journal_annee', $annee)
                         ->where('journal_mois', '<', $mois);
                  });
            })
            ->orderByDesc('journal_annee')
            ->orderByDesc('journal_mois')
            ->first();

        return [
            'bni'    => (float) ($precedent->journal_solde_bni    ?? 0),
            'bfv'    => (float) ($precedent->journal_solde_bfv    ?? 0),
            'caisse' => (float) ($precedent->journal_solde_caisse ?? 0),
        ];
    }

    public function getSoldeTotalAttribute(): float
    {
        return (float)$this->journal_solde_bni
             + (float)$this->journal_solde_bfv
             + (float)$this->journal_solde_caisse;
    }
    public function getPeriodeAttribute(): string
    {
        return $this->mois?->libelle_mois_fr . ' ' . $this->journal_annee;
    }

    public function mois(): BelongsTo        { return $this->belongsTo(Mois::class, 'journal_mois', 'numero'); }
    public function createur(): BelongsTo    { return $this->belongsTo(User::class, 'user_id'); }
    public function details(): HasMany       { return $this->hasMany(TDetailJournal::class, 'jrl_journal_id', 'journal_id'); }
    public function recettes(): HasMany {
        return $this->details()->whereHas('rubrique.chapitre',
            fn($q) => $q->where('chap_code', 'like', 'A%')
        );
    }
    public function depenses(): HasMany {
        return $this->details()->whereHas('rubrique.chapitre',
            fn($q) => $q->where('chap_code', 'like', 'B%')
        );
    }

    public function totalRecettes(): float
    {
        return $this->details()
            ->whereHas('rubrique.chapitre', fn($q) => $q->where('chap_code', 'like', 'A%'))
            ->sum('j_detail_montant');
    }
    public function totalDepenses(): float
    {
        return $this->details()
            ->whereHas('rubrique.chapitre', fn($q) => $q->where('chap_code', 'like', 'B%'))
            ->sum('j_detail_montant');
    }
}