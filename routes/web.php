<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EtudiantController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportationController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ParametresController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\ValidationController;
use Illuminate\Support\Facades\Route;

// Connexion (throttle : 5 tentatives / minute pour limiter le force-brute)
Route::get('/login', [AuthController::class, 'formulaire'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'connexion'])->middleware(['guest', 'throttle:5,1']);

// Toutes les pages suivantes demandent d'être connecté
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'deconnexion'])->name('logout');

    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

    // Profil (tous les rôles connectés)
    Route::get('/parametres', [ParametresController::class, 'edit'])->name('parametres');
    Route::put('/parametres', [ParametresController::class, 'update'])->name('parametres.update');
    Route::put('/parametres/mot-de-passe', [ParametresController::class, 'motDePasse'])->name('parametres.password');

    // Étudiants : admin, scolarité, chef de filière (pas l'enseignant)
    Route::middleware('role:administrateur,scolarite,chef_filiere')->group(function () {
        Route::resource('etudiants', EtudiantController::class)->except('show');
    });

    // Organisation académique
    Route::middleware('role:administrateur,scolarite,chef_filiere')->group(function () {
        Route::get('/organisation', [OrganisationController::class, 'index'])->name('organisation.index');
        Route::post('/organisation/modules', [OrganisationController::class, 'storeModule'])->name('organisation.modules.store');
        Route::get('/organisation/modules/{module}/modifier', [OrganisationController::class, 'editModule'])->name('organisation.modules.edit');
        Route::put('/organisation/modules/{module}', [OrganisationController::class, 'updateModule'])->name('organisation.modules.update');
        Route::delete('/organisation/modules/{module}', [OrganisationController::class, 'destroyModule'])->name('organisation.modules.destroy');
        Route::post('/organisation/departements', [OrganisationController::class, 'storeDepartement'])->name('organisation.departements.store');
        Route::post('/organisation/filieres', [OrganisationController::class, 'storeFiliere'])->name('organisation.filieres.store');
        Route::post('/organisation/niveaux', [OrganisationController::class, 'storeNiveau'])->name('organisation.niveaux.store');
        Route::post('/organisation/semestres', [OrganisationController::class, 'storeSemestre'])->name('organisation.semestres.store');
        Route::delete('/organisation/{type}/{id}', [OrganisationController::class, 'destroyElement'])->name('organisation.destroy')->whereNumber('id');
    });

    // Importation des scans et saisie des notes
    Route::middleware('role:administrateur,enseignant,chef_filiere')->group(function () {
        Route::get('/importation', [ImportationController::class, 'index'])->name('importation.index');
        Route::post('/importation', [ImportationController::class, 'store'])->name('importation.store');
        Route::delete('/importation/{feuille}', [ImportationController::class, 'destroy'])->name('importation.destroy');
        Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
        Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
    });

    // Lecture d'un scan : aussi ouverte à la scolarité (lien depuis la validation)
    Route::middleware('role:administrateur,enseignant,chef_filiere,scolarite')->group(function () {
        Route::get('/importation/{feuille}/fichier', [ImportationController::class, 'fichier'])->name('importation.fichier');
    });

    // Validation, bulletins et exports
    Route::middleware('role:administrateur,scolarite,chef_filiere')->group(function () {
        Route::get('/validation', [ValidationController::class, 'index'])->name('validation.index');
        Route::post('/validation', [ValidationController::class, 'traiter'])->name('validation.traiter');
        Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('/exports/bulletins', [ExportController::class, 'bulletins'])->name('exports.bulletins');
        Route::get('/exports/pv', [ExportController::class, 'pv'])->name('exports.pv');
        Route::get('/exports/csv', [ExportController::class, 'csv'])->name('exports.csv');
    });

    // Administration
    Route::middleware('role:administrateur')->group(function () {
        Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
        Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
        Route::post('/utilisateurs', [UtilisateurController::class, 'store'])->name('utilisateurs.store');
        Route::patch('/utilisateurs/{utilisateur}/basculer', [UtilisateurController::class, 'basculer'])->name('utilisateurs.basculer');
    });
});
