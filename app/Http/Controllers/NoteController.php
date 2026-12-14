<?php

namespace App\Http\Controllers;

use App\Models\AnneeAcademique;
use App\Models\FeuilleNote;
use App\Models\Module;
use App\Models\Note;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Saisie des notes d'un module (à partir de la feuille scannée).
 * Accès : administrateur, enseignant (ses modules), chef de filière.
 */
class NoteController extends Controller
{
    /**
     * Affiche la grille de saisie pour un module / une session.
     * La vue reçoit : $modules, $module, $session, $lignes (étudiant + note), $feuilles.
     */
    public function index(Request $request)
    {
        $modules = Module::with('semestre.niveau')
            ->when(auth()->user()->aRole('enseignant'), fn ($q) => $q->where('responsable_id', auth()->id()))
            ->orderBy('code')->get();

        $module = $request->module_id
            ? Module::with('semestre.niveau')->find($request->module_id)
            : null;

        if ($module) {
            $this->autoriserSaisie($module);
        }

        $session = $request->get('session', 'normale');
        $annee = AnneeAcademique::exigee();
        $lignes = collect();
        $feuilles = collect();

        if ($module) {
            $notes = Note::where('module_id', $module->id)
                ->where('annee_academique_id', $annee->id)
                ->where('session', $session)
                ->get()
                ->keyBy('etudiant_id');

            // Étudiants = ceux du niveau du semestre du module
            $lignes = $module->etudiants()->get()->map(
                fn ($etudiant) => ['etudiant' => $etudiant, 'note' => $notes->get($etudiant->id)]
            );
            $feuilles = FeuilleNote::where('module_id', $module->id)->latest()->get();
        }

        return view('notes.index', compact('modules', 'module', 'session', 'lignes', 'feuilles'));
    }

    /**
     * Enregistre ou soumet les notes saisies.
     * Reçoit : module_id, session, notes[etudiant_id][devoir|tp|cc|examen], feuille_note_id?, action.
     */
    public function store(Request $request)
    {
        $request->validate([
            'module_id'       => 'required|exists:modules,id',
            'session'         => 'required|in:normale,rattrapage',
            'action'          => 'nullable|in:brouillon,soumettre',
            'notes'           => 'array',
            'notes.*.*'       => 'nullable|numeric|min:0|max:20',
            'feuille_note_id' => 'nullable|exists:feuilles_notes,id',
        ], [
            'notes.*.*.max'     => 'Une note ne peut pas dépasser 20.',
            'notes.*.*.min'     => 'Une note ne peut pas être négative.',
            'notes.*.*.numeric' => 'Les notes doivent être des nombres.',
        ]);

        $module = Module::with('semestre')->findOrFail($request->module_id);
        $this->autoriserSaisie($module);

        if ($module->cloture) {
            throw ValidationException::withMessages([
                'module_id' => 'Ce module est clôturé : la saisie est interdite.',
            ]);
        }

        // IDs étudiants autorisés = niveau du semestre
        $ids_etudiants = $module->etudiants()->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach (array_keys($request->input('notes', [])) as $etudiant_id) {
            if (! in_array((int) $etudiant_id, $ids_etudiants, true)) {
                throw ValidationException::withMessages([
                    'notes' => "L'étudiant #{$etudiant_id} n'appartient pas au niveau de ce module.",
                ]);
            }
        }

        // La feuille scannée doit concerner le même module
        if ($request->feuille_note_id) {
            $feuille = FeuilleNote::findOrFail($request->feuille_note_id);
            if ((int) $feuille->module_id !== (int) $module->id) {
                throw ValidationException::withMessages([
                    'feuille_note_id' => 'Cette feuille ne correspond pas au module sélectionné.',
                ]);
            }
        }

        $annee = AnneeAcademique::exigee();
        $soumettre = $request->input('action') === 'soumettre';
        $nb = 0;

        foreach ($request->input('notes', []) as $etudiant_id => $valeurs) {
            $valeurs = array_map(
                fn ($v) => $v === '' || $v === null ? null : (float) str_replace(',', '.', $v),
                $valeurs
            );
            if (count(array_filter($valeurs, fn ($v) => $v !== null)) === 0) {
                continue;
            }

            $note = Note::firstOrNew([
                'etudiant_id'         => $etudiant_id,
                'module_id'           => $request->module_id,
                'annee_academique_id' => $annee->id,
                'session'             => $request->session,
            ]);

            if ($note->exists && ! $note->modifiable()) {
                continue;
            }

            $avant = $note->exists ? $note->only(['note_devoir', 'note_tp', 'note_cc', 'note_examen']) : null;
            $note->fill([
                'note_devoir'          => $valeurs['devoir'] ?? null,
                'note_tp'              => $valeurs['tp'] ?? null,
                'note_cc'              => $valeurs['cc'] ?? null,
                'note_examen'          => $valeurs['examen'] ?? null,
                'feuille_note_id'      => $request->feuille_note_id,
                'saisi_par'            => auth()->id(),
                'statut'               => $soumettre ? 'soumis' : 'brouillon',
                'motif_rejet'          => $soumettre ? null : $note->motif_rejet,
                'corrige_manuellement' => true,
            ])->save();

            Audit::log(
                $soumettre ? 'soumission_note' : ($avant ? 'modification_note' : 'saisie_note'),
                $note,
                $avant,
                $note->only(['note_devoir', 'note_tp', 'note_cc', 'note_examen', 'moyenne'])
            );
            $nb++;
        }

        if ($request->feuille_note_id) {
            FeuilleNote::whereKey($request->feuille_note_id)->update([
                'statut'     => $soumettre ? 'soumis' : 'brouillon',
                'statut_ocr' => 'termine',
            ]);
        }

        return redirect()
            ->route('notes.index', ['module_id' => $request->module_id, 'session' => $request->session])
            ->with('success', $soumettre
                ? "{$nb} note(s) enregistrée(s) et soumise(s) à validation."
                : "{$nb} note(s) enregistrée(s) en brouillon.");
    }

    /**
     * Admin / chef : tous les modules. Enseignant : uniquement s'il est responsable.
     */
    private function autoriserSaisie(Module $module): void
    {
        if (auth()->user()->aRole('administrateur', 'chef_filiere')) {
            return;
        }

        if (auth()->user()->aRole('enseignant') && (int) $module->responsable_id === (int) auth()->id()) {
            return;
        }

        abort(403, "Vous n'êtes pas autorisé à saisir les notes de ce module.");
    }
}
