<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\Niveau;
use App\Models\Semestre;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Organisation académique : Département → Filière → Niveau → Semestre → Module.
 * Accès : administrateur, scolarité, chef de filière.
 */
class OrganisationController extends Controller
{
    /**
     * Page principale : liste des modules + blocs structure + formulaire nouveau module.
     * La vue reçoit : $modules (paginé), $departements, $filieres, $niveaux,
     * $semestres, $enseignants (selects), $module (modèle vide pour le formulaire).
     */
    public function index(Request $request)
    {
        $modules = Module::with('filiere', 'semestre.niveau', 'responsable')
            ->when($request->recherche, fn ($requete, $recherche) => $requete->where(
                fn ($q) => $q->where('code', 'like', "%{$recherche}%")->orWhere('intitule', 'like', "%{$recherche}%")
            ))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('organisation.index', [
            'modules'      => $modules,
            'departements' => Departement::withCount('filieres')->orderBy('nom')->get(),
            'filieres'     => Filiere::with('departement', 'responsable')->orderBy('nom')->get(),
            'niveaux'      => Niveau::with('filiere')->withCount('etudiants')->orderBy('libelle')->get(),
            'semestres'    => Semestre::with('niveau')->orderBy('code')->get(),
            'enseignants'  => $this->listeEnseignants(),
            'module'       => new Module(['coefficient' => 1, 'credits' => 3, 'statut' => 'actif']),
        ]);
    }

    /**
     * Formulaire d'édition d'un module.
     * La vue reçoit : $module, $filieres, $semestres, $enseignants.
     */
    public function editModule(Module $module)
    {
        return view('organisation.module', [
            'module'      => $module,
            'filieres'    => Filiere::orderBy('nom')->get(),
            'semestres'   => Semestre::with('niveau')->orderBy('code')->get(),
            'enseignants' => $this->listeEnseignants(),
        ]);
    }

    /**
     * Crée un module. Reçoit les champs du partial _champs_module.
     */
    public function storeModule(Request $request)
    {
        $module = Module::create($this->validerModule($request));
        Audit::log('creation', $module, null, $module->toArray());

        return back()->with('success', "Le module {$module->code} a été créé.");
    }

    /**
     * Met à jour un module existant, puis revient à la liste.
     */
    public function updateModule(Request $request, Module $module)
    {
        $avant = $module->toArray();
        $module->update($this->validerModule($request, $module));
        Audit::log('modification', $module, $avant, $module->toArray());

        return redirect()->route('organisation.index')->with('success', "Le module {$module->code} a été modifié.");
    }

    /**
     * Supprime un module (notes liées en cascade BDD).
     */
    public function destroyModule(Module $module)
    {
        Audit::log('suppression', $module, $module->toArray());
        $module->delete();

        return back()->with('success', "Le module {$module->code} a été supprimé.");
    }

    /**
     * Ajoute un département (code + nom).
     */
    public function storeDepartement(Request $request)
    {
        $departement = Departement::create($request->validate([
            'code' => 'required|string|max:20|unique:departements,code',
            'nom'  => 'required|string|max:150',
        ]));
        Audit::log('creation', $departement, null, $departement->toArray());

        return back()->with('success', "Le département {$departement->nom} a été créé.");
    }

    /**
     * Ajoute une filière rattachée à un département.
     */
    public function storeFiliere(Request $request)
    {
        $filiere = Filiere::create($request->validate([
            'departement_id' => 'required|exists:departements,id',
            'code'           => 'required|string|max:20|unique:filieres,code',
            'nom'            => 'required|string|max:150',
            'responsable_id' => 'nullable|exists:users,id',
        ]));
        Audit::log('creation', $filiere, null, $filiere->toArray());

        return back()->with('success', "La filière {$filiere->nom} a été créée.");
    }

    /**
     * Ajoute un niveau (ex. L3) dans une filière.
     */
    public function storeNiveau(Request $request)
    {
        $donnees = $request->validate([
            'filiere_id' => 'required|exists:filieres,id',
            'code'       => ['required', 'string', 'max:10', Rule::unique('niveaux')->where('filiere_id', $request->filiere_id)],
            'libelle'    => 'required|string|max:150',
        ]);
        $niveau = Niveau::create($donnees);
        Audit::log('creation', $niveau, null, $donnees);

        return back()->with('success', "Le niveau {$niveau->libelle} a été créé.");
    }

    /**
     * Ajoute un semestre (ex. S5) dans un niveau.
     */
    public function storeSemestre(Request $request)
    {
        $donnees = $request->validate([
            'niveau_id' => 'required|exists:niveaux,id',
            'code'      => ['required', 'string', 'max:10', Rule::unique('semestres')->where('niveau_id', $request->niveau_id)],
            'libelle'   => 'required|string|max:100',
        ]);
        $semestre = Semestre::create($donnees);
        Audit::log('creation', $semestre, null, $donnees);

        return back()->with('success', "Le semestre {$semestre->libelle} a été créé.");
    }

    /**
     * Supprime un département, une filière, un niveau ou un semestre.
     * Attention : cascade BDD (enfants + notes éventuelles).
     */
    public function destroyElement(string $type, int $id)
    {
        $classe = [
            'departement' => Departement::class,
            'filiere'     => Filiere::class,
            'niveau'      => Niveau::class,
            'semestre'    => Semestre::class,
        ][$type] ?? abort(404);

        $element = $classe::findOrFail($id);
        Audit::log('suppression', $element, $element->toArray());
        $element->delete();

        return back()->with('success', 'Élément supprimé (ainsi que ses éléments rattachés).');
    }

    /**
     * Utilisateurs pouvant être responsables de module / chef de filière.
     */
    private function listeEnseignants()
    {
        return User::whereIn('role', ['enseignant', 'chef_filiere', 'administrateur'])
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get();
    }

    /**
     * Valide les champs module + cohérence filière ↔ semestre.
     * Le semestre doit appartenir à un niveau de la filière choisie.
     */
    private function validerModule(Request $request, ?Module $module = null): array
    {
        $donnees = $request->validate([
            'code'           => ['required', 'string', 'max:20', Rule::unique('modules')->ignore($module)],
            'intitule'       => 'required|string|max:150',
            'filiere_id'     => 'required|exists:filieres,id',
            'semestre_id'    => 'required|exists:semestres,id',
            'responsable_id' => 'nullable|exists:users,id',
            'coefficient'    => 'required|numeric|min:0.5|max:10',
            'credits'        => 'required|integer|min:0|max:30',
            'statut'         => 'required|in:'.implode(',', array_keys(Module::STATUTS)),
        ]);

        $semestre = Semestre::with('niveau')->findOrFail($donnees['semestre_id']);
        if ((int) $semestre->niveau->filiere_id !== (int) $donnees['filiere_id']) {
            throw ValidationException::withMessages([
                'semestre_id' => 'Ce semestre n\'appartient pas à la filière sélectionnée.',
            ]);
        }

        $donnees['cloture'] = $request->boolean('cloture');

        return $donnees;
    }
}
