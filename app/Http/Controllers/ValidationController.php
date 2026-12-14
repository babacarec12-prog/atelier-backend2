<?php

namespace App\Http\Controllers;

use App\Models\Filiere;
use App\Models\Module;
use App\Models\Note;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Validation des notes.
 * Workflow : Brouillon → Soumis → Validé → Verrouillé (ou Rejeté).
 * Accès : administrateur, scolarité, chef de filière.
 */
class ValidationController extends Controller
{
    /**
     * Liste filtrée des notes à traiter + compteurs.
     * La vue reçoit : $notes, $statut, $compteurs, $filieres, $modules.
     */
    public function index(Request $request)
    {
        $statut = $request->get('statut', 'soumis');

        $requete = Note::with('etudiant', 'module.semestre.niveau');
        $this->restreindrePerimetre($requete);

        $notes = (clone $requete)
            ->when($statut !== 'tous', fn ($q) => $q->where('statut', $statut))
            ->when($request->module_id, fn ($q, $module_id) => $q->where('module_id', $module_id))
            ->when($request->filiere_id, fn ($q, $filiere_id) => $q->whereHas(
                'module',
                fn ($q) => $q->where('filiere_id', $filiere_id)
            ))
            ->when($request->recherche, function ($q, $recherche) {
                $q->whereHas('etudiant', fn ($q) => $q
                    ->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%")
                    ->orWhere('matricule', 'like', "%{$recherche}%"));
            })
            ->orderBy('module_id')
            ->paginate(25)
            ->withQueryString();

        // Compteurs : 2 requêtes au lieu de 4 (groupBy + « validées aujourd'hui »)
        $par_statut = (clone $requete)
            ->selectRaw('statut, count(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $compteurs = [
            'soumis' => (int) ($par_statut['soumis'] ?? 0),
            'valide' => (clone $requete)->where('statut', 'valide')->whereDate('updated_at', today())->count(),
            'rejete' => (int) ($par_statut['rejete'] ?? 0),
            'total'  => (int) $par_statut->sum(),
        ];

        return view('validation.index', [
            'notes'     => $notes,
            'statut'    => $statut,
            'compteurs' => $compteurs,
            'filieres'  => $this->filieresAccessibles(),
            'modules'   => $this->modulesAccessibles(),
        ]);
    }

    /**
     * Traite une action en masse sur les notes cochées.
     * Reçoit : ids[], action (valider|rejeter|verrouiller|deverrouiller), motif?
     */
    public function traiter(Request $request)
    {
        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'exists:notes,id',
            'action' => 'required|in:valider,rejeter,verrouiller,deverrouiller',
            'motif'  => 'required_if:action,rejeter|nullable|string|max:255',
        ], [
            'ids.required'      => 'Sélectionnez au moins une note.',
            'motif.required_if' => 'Indiquez le motif du rejet.',
        ]);

        // Transitions autorisées : [statuts de départ] → statut d'arrivée
        $transitions = [
            'valider'       => [['soumis'], 'valide'],
            'rejeter'       => [['soumis', 'valide'], 'rejete'],
            'verrouiller'   => [['valide'], 'verrouille'],
            'deverrouiller' => [['verrouille'], 'valide'],
        ];
        [$depuis, $vers] = $transitions[$request->action];

        if ($request->action === 'deverrouiller' && ! auth()->user()->aRole('administrateur')) {
            return back()->with('erreur', "Seul l'administrateur peut déverrouiller des notes.");
        }

        $requete = Note::whereIn('id', $request->ids)->whereIn('statut', $depuis);
        $this->restreindrePerimetre($requete);

        $nb = 0;
        foreach ($requete->get() as $note) {
            $avant = $note->statut;
            $note->update([
                'statut'      => $vers,
                'motif_rejet' => $vers === 'rejete' ? $request->motif : $note->motif_rejet,
            ]);
            Audit::log(
                'validation_'.$request->action,
                $note,
                ['statut' => $avant],
                ['statut' => $vers],
                $request->motif
            );
            $nb++;
        }

        $ignorees = count($request->ids) - $nb;

        return back()->with(
            'success',
            "{$nb} note(s) traitée(s).".($ignorees ? " {$ignorees} ignorée(s) (statut incompatible ou hors périmètre)." : '')
        );
    }

    /**
     * Chef de filière : uniquement les notes des filières dont il est responsable.
     * Admin / scolarité : pas de filtre (tout le catalogue).
     */
    private function restreindrePerimetre(Builder $requete): void
    {
        if (auth()->user()->role !== 'chef_filiere') {
            return;
        }

        $ids_filieres = Filiere::where('responsable_id', auth()->id())->pluck('id');
        $requete->whereHas('module', fn ($q) => $q->whereIn('filiere_id', $ids_filieres));
    }

    private function filieresAccessibles()
    {
        return Filiere::query()
            ->when(
                auth()->user()->role === 'chef_filiere',
                fn ($q) => $q->where('responsable_id', auth()->id())
            )
            ->orderBy('nom')
            ->get();
    }

    private function modulesAccessibles()
    {
        return Module::query()
            ->when(
                auth()->user()->role === 'chef_filiere',
                fn ($q) => $q->whereIn(
                    'filiere_id',
                    Filiere::where('responsable_id', auth()->id())->pluck('id')
                )
            )
            ->orderBy('code')
            ->get();
    }
}
