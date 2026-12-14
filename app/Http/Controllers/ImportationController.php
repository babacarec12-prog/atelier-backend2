<?php

namespace App\Http\Controllers;

use App\Models\AnneeAcademique;
use App\Models\FeuilleNote;
use App\Models\Module;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Dépôt des feuilles de notes scannées (PDF, JPG, PNG).
 * Accès routes : administrateur, enseignant, chef de filière (+ scolarité en lecture fichier).
 */
class ImportationController extends Controller
{
    /**
     * Affiche le formulaire d'import et la liste des scans.
     * La vue reçoit : $modules (select), $feuilles (tableau paginé).
     */
    public function index()
    {
        $requete_feuilles = FeuilleNote::with('module', 'enseignant')->latest();

        // Un enseignant ne voit que ses dépôts (ou ceux de ses modules)
        if (auth()->user()->aRole('enseignant')) {
            $requete_feuilles->where(function ($q) {
                $q->where('enseignant_id', auth()->id())
                    ->orWhereHas('module', fn ($m) => $m->where('responsable_id', auth()->id()));
            });
        }

        return view('importation.index', [
            'modules'  => $this->modulesAccessibles()->get(),
            'feuilles' => $requete_feuilles->paginate(10),
        ]);
    }

    /**
     * Enregistre un ou plusieurs fichiers scannés pour un module.
     * Reçoit : module_id, session, date_examen?, fichiers[].
     */
    public function store(Request $request)
    {
        $request->validate([
            'module_id'   => 'required|exists:modules,id',
            'session'     => 'required|in:normale,rattrapage',
            'date_examen' => 'nullable|date',
            'fichiers'    => 'required|array|min:1',
            'fichiers.*'  => 'file|mimes:pdf,jpg,jpeg,png|max:25600',
        ], ['fichiers.required' => 'Choisissez au moins un fichier.']);

        $module = Module::findOrFail($request->module_id);
        $this->autoriserModule($module);

        $annee = AnneeAcademique::exigee();

        foreach ($request->file('fichiers') as $fichier) {
            $chemin = $fichier->store("scans/{$annee->libelle}/module-{$request->module_id}", 'local');
            $extension = strtolower($fichier->getClientOriginalExtension());
            $feuille = FeuilleNote::create([
                'module_id'           => $request->module_id,
                'annee_academique_id' => $annee->id,
                'enseignant_id'       => auth()->id(),
                'session'             => $request->session,
                'date_examen'         => $request->date_examen,
                'nom_fichier'         => $fichier->getClientOriginalName(),
                'chemin_fichier'      => $chemin,
                'type_fichier'        => $extension === 'jpeg' ? 'jpg' : $extension,
                'taille'              => $fichier->getSize(),
                'source'              => 'upload',
                'statut_ocr'          => 'en_attente',
                'statut'              => 'brouillon',
            ]);
            Audit::log('import_scan', $feuille, null, ['fichier' => $feuille->nom_fichier]);
        }

        return back()->with('success', count($request->file('fichiers')).' fichier(s) importé(s). Saisissez maintenant les notes à partir du scan.');
    }

    /**
     * Affiche / télécharge le fichier scan dans le navigateur.
     */
    public function fichier(FeuilleNote $feuille)
    {
        $feuille->loadMissing('module');
        $this->autoriserConsultation($feuille);

        abort_unless(Storage::disk('local')->exists($feuille->chemin_fichier), 404);

        return Storage::disk('local')->response($feuille->chemin_fichier, $feuille->nom_fichier);
    }

    /**
     * Supprime un scan (fichier disque + ligne BDD).
     */
    public function destroy(FeuilleNote $feuille)
    {
        $this->autoriserSuppression($feuille);

        Storage::disk('local')->delete($feuille->chemin_fichier);
        Audit::log('suppression', $feuille, ['fichier' => $feuille->nom_fichier]);
        $feuille->delete();

        return back()->with('success', 'Le scan a été supprimé.');
    }

    /**
     * Modules proposés dans le select : tous, sauf pour l'enseignant (ses modules seulement).
     */
    private function modulesAccessibles()
    {
        return Module::with('semestre.niveau')
            ->when(auth()->user()->aRole('enseignant'), fn ($q) => $q->where('responsable_id', auth()->id()))
            ->orderBy('code');
    }

    /**
     * Vérifie qu'un enseignant n'importe pas sur un module dont il n'est pas responsable.
     */
    private function autoriserModule(Module $module): void
    {
        if (auth()->user()->aRole('administrateur', 'chef_filiere')) {
            return;
        }

        if (auth()->user()->aRole('enseignant') && (int) $module->responsable_id === (int) auth()->id()) {
            return;
        }

        throw ValidationException::withMessages([
            'module_id' => "Vous n'êtes pas responsable de ce module.",
        ]);
    }

    private function autoriserConsultation(FeuilleNote $feuille): void
    {
        $user = auth()->user();

        if ($user->aRole('administrateur', 'scolarite', 'chef_filiere')) {
            return;
        }

        if ($user->aRole('enseignant') && (
            (int) $feuille->enseignant_id === (int) $user->id
            || (int) $feuille->module?->responsable_id === (int) $user->id
        )) {
            return;
        }

        abort(403, "Vous n'avez pas les droits pour consulter ce scan.");
    }

    private function autoriserSuppression(FeuilleNote $feuille): void
    {
        $user = auth()->user();

        if ($user->aRole('administrateur')) {
            return;
        }

        if ((int) $feuille->enseignant_id === (int) $user->id) {
            return;
        }

        abort(403, 'Vous ne pouvez supprimer que vos propres scans.');
    }
}
