<?php

namespace App\Http\Controllers;

use App\Models\AnneeAcademique;
use App\Models\Etudiant;
use App\Models\Niveau;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD des étudiants.
 * Flow : liste → création → modification → suppression (messages flash).
 * Accès : administrateur, scolarité, chef de filière (voir routes/web.php).
 */
class EtudiantController extends Controller
{
    /**
     * Affiche la liste paginée des étudiants.
     * Pourquoi : point d'entrée du module (recherche + filtre niveau).
     * La vue reçoit : $etudiants (paginator), $niveaux (filtre select).
     */
    public function index(Request $request)
    {
        $etudiants = Etudiant::with('niveau', 'annee')
            ->when($request->recherche, function ($requete, $recherche) {
                $requete->where(fn ($q) => $q->where('matricule', 'like', "%{$recherche}%")
                    ->orWhere('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%"));
            })
            ->when($request->niveau_id, fn ($requete, $niveau_id) => $requete->where('niveau_id', $niveau_id))
            ->orderBy('nom')->orderBy('prenom')
            ->paginate(15)->withQueryString();

        $niveaux = Niveau::orderBy('libelle')->get();

        return view('etudiants.index', compact('etudiants', 'niveaux'));
    }

    /**
     * Affiche le formulaire d'ajout (même vue que l'édition).
     * Pourquoi : un seul template Blade pour create et edit.
     * La vue reçoit : $etudiant (vide), $niveaux, $annees.
     */
    public function create()
    {
        return view('etudiants.create', $this->listes() + ['etudiant' => new Etudiant()]);
    }

    /**
     * Enregistre un nouvel étudiant en base.
     * Reçoit les champs du formulaire (matricule, nom, prénom, niveau…).
     * Redirige vers la liste avec un message de succès.
     */
    public function store(Request $request)
    {
        $donnees = $request->validate($this->regles());
        $etudiant = Etudiant::create($donnees);
        Audit::log('creation', $etudiant, null, $donnees);

        return redirect()->route('etudiants.index')
            ->with('success', "L'étudiant {$etudiant->nom_complet} a été ajouté.");
    }

    /**
     * Affiche le formulaire prérempli pour modifier un étudiant.
     * Laravel injecte $etudiant grâce au route-model binding ({etudiant}).
     * La vue reçoit : $etudiant (existant), $niveaux, $annees.
     */
    public function edit(Etudiant $etudiant)
    {
        return view('etudiants.create', $this->listes() + ['etudiant' => $etudiant]);
    }

    /**
     * Met à jour un étudiant existant.
     * Reçoit les mêmes champs que store ; ignore l'unicité pour l'étudiant courant.
     */
    public function update(Request $request, Etudiant $etudiant)
    {
        $donnees = $request->validate($this->regles($etudiant));
        $avant = $etudiant->only(array_keys($donnees));
        $etudiant->update($donnees);
        Audit::log('modification', $etudiant, $avant, $donnees);

        return redirect()->route('etudiants.index')
            ->with('success', "L'étudiant {$etudiant->nom_complet} a été modifié.");
    }

    /**
     * Supprime un étudiant (et ses notes en cascade BDD).
     * On journalise avant le delete pour garder une trace.
     */
    public function destroy(Etudiant $etudiant)
    {
        $nom_complet = $etudiant->nom_complet;
        Audit::log('suppression', $etudiant, $etudiant->toArray());
        $etudiant->delete();

        return redirect()->route('etudiants.index')
            ->with('success', "L'étudiant {$nom_complet} a été supprimé.");
    }

    /**
     * Listes déroulantes partagées par create et edit.
     */
    private function listes(): array
    {
        return [
            'niveaux' => Niveau::orderBy('libelle')->get(),
            'annees'  => AnneeAcademique::orderByDesc('libelle')->get(),
        ];
    }

    /**
     * Règles de validation (création et modification).
     * $etudiant sert à ignorer son propre matricule/email lors d'un update.
     */
    private function regles(?Etudiant $etudiant = null): array
    {
        return [
            'matricule'           => ['required', 'string', 'max:50', Rule::unique('etudiants')->ignore($etudiant)],
            'prenom'              => 'required|string|max:100',
            'nom'                 => 'required|string|max:100',
            'email'               => ['nullable', 'email', Rule::unique('etudiants')->ignore($etudiant)],
            'date_naissance'      => 'nullable|date',
            'groupe'              => 'nullable|string|max:50',
            'niveau_id'           => 'required|exists:niveaux,id',
            'annee_academique_id' => 'required|exists:annees_academiques,id',
        ];
    }
}
