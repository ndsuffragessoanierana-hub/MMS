<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FideleController;
use App\Http\Controllers\FaritraController;
use App\Http\Controllers\ApvController;
use App\Http\Controllers\FikambananaController;
use App\Http\Controllers\InventaireController;
use App\Http\Controllers\TypeFitaovanaController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\EmplacementController;
use App\Http\Controllers\Finance\JournalController;
use App\Http\Controllers\Finance\RubriqueController;
use App\Http\Controllers\Finance\ChapitreController;
use App\Http\Controllers\Finance\RecapController;
use App\Http\Controllers\Finance\BudgetController;
use App\Http\Controllers\Finance\ExerciceController;
use App\Http\Controllers\Finance\VersementController;
use App\Http\Controllers\Finance\BilletageController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\RoleMenuController as AdminRoleMenuController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use Illuminate\Support\Facades\Route;

// ── Page d'accueil publique ──
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// ── Profil Breeze ──
Route::middleware('auth')->group(function () {
    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ── Application ECAR (utilisateur connecté) ──
Route::middleware('auth')->group(function () {

    // Dashboard : accessible à tout utilisateur connecté (évite une boucle de 403 après login)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Module Fidèles (code menu : fideles) ──
    Route::middleware('menu:fideles')->group(function () {
        Route::resource('fideles',  FideleController::class);
        Route::resource('faritraS', FaritraController::class);
        Route::resource('apvs',     ApvController::class);
        Route::get('apv-par-faritra/{id}', [FideleController::class, 'apvParFaritra'])
             ->name('apv.par.faritra');
    });

    // ── Fikambanana / Vaomiera (code menu : fikambananas) ──
    Route::middleware('menu:fikambananas')->group(function () {
        Route::resource('fikambananas', FikambananaController::class);
        Route::post('fikambananas/{fikambanana}/membres',
            [FikambananaController::class, 'ajouterMembre'])->name('fikambananas.membres.ajouter');
        Route::delete('fikambananas/{fikambanana}/membres/{matricule}',
            [FikambananaController::class, 'retirerMembre'])->name('fikambananas.membres.retirer');
    });

    // ── Module Inventaire (code menu : inventaire) ──
    Route::middleware('menu:inventaire')->group(function () {
        Route::get('inventaire/pdf', [InventaireController::class, 'exportPdf'])->name('inventaire.pdf');
        Route::resource('inventaire',      InventaireController::class);
        Route::resource('type-fitaovanas', TypeFitaovanaController::class);

        // Emplacements
        Route::resource('emplacements', EmplacementController::class);
        // Assignation / déplacement d'un équipement depuis la fiche emplacement
        Route::post('emplacements/{emplacement}/equipements',
            [EmplacementController::class, 'addEquipment'])->name('emplacements.equipements.add');
        Route::delete('emplacements/{emplacement}/equipements/{fitaovana}',
            [EmplacementController::class, 'removeEquipment'])->name('emplacements.equipements.remove');
    });

    // ── Agenda (code menu : agenda) ──
    Route::middleware('menu:agenda')->group(function () {
        Route::resource('agenda', AgendaController::class);
    });

    // ── Module Finances ──
    Route::prefix('finances')->name('finances.')->group(function () {

        // Livre Journal, écritures, versements, billetages (code menu : journal)
        Route::middleware('menu:journal')->group(function () {
            Route::resource('journals', JournalController::class);
            Route::get('journals/{journal}/pdf', [JournalController::class, 'exportPdf'])
                 ->name('journals.pdf');

            Route::post('journals/{journal}/ecritures',
                [JournalController::class, 'storeEcriture'])->name('journals.ecritures.store');
            Route::put('ecritures/{detail}',
                [JournalController::class, 'updateEcriture'])->name('ecritures.update');
            Route::delete('ecritures/{detail}',
                [JournalController::class, 'destroyEcriture'])->name('ecritures.destroy');

            Route::prefix('versements')->name('versements.')->group(function () {
                Route::get('/{j_detail_numero}',       [VersementController::class, 'index'])->name('index');
                Route::post('/{j_detail_numero}',      [VersementController::class, 'store'])->name('store');
                Route::put('/{j_detail_numero}/{id}',  [VersementController::class, 'update'])->name('update');
                Route::delete('/{j_detail_numero}/{id}', [VersementController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('billetages')->name('billetages.')->group(function () {
                Route::get('/{j_detail_numero}',  [BilletageController::class, 'index'])->name('index');
                Route::post('/{j_detail_numero}', [BilletageController::class, 'store'])->name('store');
            });
        });

        // Rubriques & Chapitres (code menu : rubriques)
        Route::middleware('menu:rubriques')->group(function () {
            Route::resource('rubriques', RubriqueController::class)->except(['show', 'create', 'edit']);
            Route::resource('chapitres', ChapitreController::class)->except(['show', 'create', 'edit']);
        });

        // Récapitulatifs (code menu : recap)
        Route::middleware('menu:recap')->group(function () {
            Route::get('recap/rubrique',  [RecapController::class, 'parRubrique'])->name('recap.rubrique');
            Route::get('recap/chapitre',  [RecapController::class, 'parChapitre'])->name('recap.chapitre');
            Route::get('recap/evolution', [RecapController::class, 'evolutionSolde'])->name('recap.evolution');
            Route::get('recap/compte',    [RecapController::class, 'parCompte'])->name('recap.compte');

            Route::get('recap/rubrique/pdf', [RecapController::class, 'pdfRubrique'])->name('recap.rubrique.pdf');
            Route::get('recap/chapitre/pdf', [RecapController::class, 'pdfChapitre'])->name('recap.chapitre.pdf');
            Route::get('recap/compte/pdf',   [RecapController::class, 'pdfCompte'])->name('recap.compte.pdf');
        });

        // Budget & exercices (code menu : budget)
        Route::middleware('menu:budget')->group(function () {
            Route::get('budget/annuel',      [BudgetController::class, 'annuel'])->name('budget.annuel');
            Route::post('budget/annuel',     [BudgetController::class, 'storeAnnuel'])->name('budget.annuel.store');
            Route::get('budget/annuel/pdf',  [BudgetController::class, 'exportPdfAnnuel'])->name('budget.annuel.pdf');
            Route::get('budget/mensuel',     [BudgetController::class, 'mensuel'])->name('budget.mensuel');
            Route::post('budget/mensuel',    [BudgetController::class, 'storeMensuel'])->name('budget.mensuel.store');
            Route::get('budget/mensuel/pdf', [BudgetController::class, 'exportPdfMensuel'])->name('budget.mensuel.pdf');

            Route::post('exercices', [ExerciceController::class, 'store'])->name('exercices.store');
        });
    });

    // ── Administration (admin uniquement) ──
    Route::prefix('administration')->name('admin.')->middleware('admin')->group(function () {
        Route::resource('users', AdminUserController::class)->except('show');
        Route::resource('roles', AdminRoleController::class)->except('show');
        Route::get('roles/{role}/menus', [AdminRoleMenuController::class, 'edit'])->name('roles.menus');
        Route::put('roles/{role}/menus', [AdminRoleMenuController::class, 'update'])->name('roles.menus.update');
        Route::resource('menus', AdminMenuController::class)->except('show');
    });
});

require __DIR__.'/auth.php';