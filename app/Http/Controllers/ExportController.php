<?php

namespace App\Http\Controllers;

use App\Models\AnneeAcademique;
use App\Models\Etudiant;
use App\Models\Note;
use App\Models\Semestre;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bulletins, PV de délibération et exports CSV.
 * Accès : administrateur, scolarité, chef de filière.
 */
class ExportController extends Controller
{
    /**
     * Page des formulaires d'export + historique récent.
     * La vue reçoit : $semestres, $etudiants, $historique.
     */
    public function index()
    {
        return view('exports.index', [
            'semestres'  => Semestre::with('niveau')->orderBy('code')->get(),
            'etudiants'  => Etudiant::orderBy('nom')->orderBy('prenom')->get(),
            'historique' => DB::table('exports')
                ->leftJoin('users', 'users.id', '=', 'exports.user_id')
                ->select('exports.*', 'users.prenom', 'users.nom')
                ->orderByDesc('exports.id')
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Bulletin d'un étudiant ou de toute une classe (GET : semestre_id, etudiant_id?).
     * La vue reçoit : $bulletins, $semestre, $annee, $libelle_session.
     */
    public function bulletins(Request $request)
    {
        $this->validerParametresExport($request, [
            'semestre_id' => 'required|exists:semestres,id',
            'etudiant_id' => 'nullable|exists:etudiants,id',
        ]);

        $semestre = Semestre::with('niveau.filiere.departement', 'modules')->findOrFail($request->semestre_id);
        $etudiants = $request->etudiant_id
            ? Etudiant::whereKey($request->etudiant_id)->get()
            : Etudiant::where('niveau_id', $semestre->niveau_id)->orderBy('nom')->orderBy('prenom')->get();

        if ($etudiants->isEmpty()) {
            return back()->with('erreur', 'Aucun étudiant dans ce niveau.');
        }

        // Une seule requête notes pour tout le semestre (évite le N+1)
        $notes_par_etudiant = $this->chargerNotes($semestre);
        $classement = $this->classement($semestre, $etudiants, $notes_par_etudiant);

        $bulletins = $etudiants->map(fn ($etudiant) => $this->bulletin(
            $etudiant,
            $semestre,
            $notes_par_etudiant->get($etudiant->id, collect())
        ) + [
            'rang'      => $classement[$etudiant->id] ?? null,
            'effectif'  => count($classement),
        ]);

        $this->historique('bulletin', 'pdf', $semestre);

        return view('exports.bulletin', [
            'bulletins'       => $bulletins,
            'semestre'        => $semestre,
            'annee'           => AnneeAcademique::courante(),
            'libelle_session' => $this->libelleSession(),
        ]);
    }

    /**
     * Procès-verbal de délibération (GET : semestre_id).
     */
    public function pv(Request $request)
    {
        $this->validerParametresExport($request, [
            'semestre_id' => 'required|exists:semestres,id',
        ]);

        $semestre = Semestre::with('niveau.filiere.departement', 'modules')->findOrFail($request->semestre_id);
        $etudiants = Etudiant::where('niveau_id', $semestre->niveau_id)->orderBy('nom')->orderBy('prenom')->get();
        $notes_par_etudiant = $this->chargerNotes($semestre);
        $classement = $this->classement($semestre, $etudiants, $notes_par_etudiant);

        $lignes = $etudiants
            ->map(fn ($etudiant) => $this->bulletin(
                $etudiant,
                $semestre,
                $notes_par_etudiant->get($etudiant->id, collect())
            ) + ['rang' => $classement[$etudiant->id] ?? null])
            ->sortBy(fn ($ligne) => $ligne['rang'] ?? 999)
            ->values();

        $admis = $lignes->where('decision', 'Admis(e)')->count();
        $this->historique('pv_deliberation', 'pdf', $semestre);

        return view('exports.pv', [
            'lignes'          => $lignes,
            'semestre'        => $semestre,
            'annee'           => AnneeAcademique::courante(),
            'libelle_session' => $this->libelleSession(),
            'stats'           => [
                'effectif' => $lignes->count(),
                'admis'    => $admis,
                'taux'     => $lignes->count() ? round($admis / $lignes->count() * 100, 1) : 0,
                'moyenne'  => $lignes->whereNotNull('moyenne')->avg('moyenne'),
            ],
        ]);
    }

    /**
     * Export CSV des moyennes d'un semestre (GET : semestre_id).
     */
    public function csv(Request $request)
    {
        $this->validerParametresExport($request, [
            'semestre_id' => 'required|exists:semestres,id',
        ]);

        $semestre = Semestre::with('modules', 'niveau')->findOrFail($request->semestre_id);
        $etudiants = Etudiant::where('niveau_id', $semestre->niveau_id)->orderBy('nom')->get();
        $notes_par_etudiant = $this->chargerNotes($semestre);
        $this->historique('donnees_brutes', 'csv', $semestre);

        $nom_fichier = 'notes_'.str_replace(' ', '_', $semestre->niveau->code.'_'.$semestre->code).'.csv';

        return response()->streamDownload(function () use ($semestre, $etudiants, $notes_par_etudiant) {
            $fichier = fopen('php://output', 'w');
            fwrite($fichier, "\xEF\xBB\xBF");
            $entete = ['Matricule', 'Nom', 'Prénom'];
            foreach ($semestre->modules as $module) {
                $entete[] = $module->code.' (coef '.$module->coefficient.')';
            }
            fputcsv($fichier, array_merge($entete, ['Moyenne', 'Crédits', 'Décision']), ';');

            foreach ($etudiants as $etudiant) {
                $bulletin = $this->bulletin(
                    $etudiant,
                    $semestre,
                    $notes_par_etudiant->get($etudiant->id, collect())
                );
                $ligne = [$etudiant->matricule, $etudiant->nom, $etudiant->prenom];
                foreach ($bulletin['lignes'] as $detail) {
                    $ligne[] = $detail['moyenne'] !== null ? number_format($detail['moyenne'], 2, ',', '') : '';
                }
                fputcsv($fichier, array_merge($ligne, [
                    $bulletin['moyenne'] !== null ? number_format($bulletin['moyenne'], 2, ',', '') : '',
                    $bulletin['credits'].'/'.$bulletin['credits_total'],
                    $bulletin['decision'],
                ]), ';');
            }
            fclose($fichier);
        }, $nom_fichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Charge toutes les notes validées/verrouillées du semestre en une requête.
     * Structure : [etudiant_id => [module_id => Collection de notes]].
     */
    private function chargerNotes(Semestre $semestre): Collection
    {
        return Note::whereIn('module_id', $semestre->modules->pluck('id'))
            ->whereIn('statut', ['valide', 'verrouille'])
            ->get()
            ->groupBy('etudiant_id')
            ->map(fn (Collection $notes) => $notes->groupBy('module_id'));
    }

    /**
     * Calcule le bulletin d'un étudiant à partir des notes déjà chargées.
     * Si plusieurs sessions (normale / rattrapage), on garde la meilleure moyenne.
     */
    private function bulletin(Etudiant $etudiant, Semestre $semestre, Collection $notes_par_module): array
    {
        $lignes = [];
        $somme = $coefs = $credits = $credits_total = 0;
        $complet = true;

        foreach ($semestre->modules as $module) {
            $note = optional($notes_par_module->get($module->id))->sortByDesc('moyenne')->first();
            $moyenne = $note?->moyenne !== null ? (float) $note->moyenne : null;
            $credits_total += $module->credits;

            if ($moyenne === null) {
                $complet = false;
            } else {
                $somme += $moyenne * $module->coefficient;
                $coefs += $module->coefficient;
                if ($moyenne >= 10) {
                    $credits += $module->credits;
                }
            }
            $lignes[] = ['module' => $module, 'note' => $note, 'moyenne' => $moyenne];
        }

        $moyenne_generale = $coefs ? round($somme / $coefs, 2) : null;
        $decision = ! $complet ? 'En attente' : ($moyenne_generale >= 10 ? 'Admis(e)' : 'Ajourné(e)');

        return [
            'etudiant'      => $etudiant,
            'lignes'        => $lignes,
            'moyenne'       => $moyenne_generale,
            'credits'       => $credits,
            'credits_total' => $credits_total,
            'decision'      => $decision,
            'mention'       => $this->mention($complet ? $moyenne_generale : null),
        ];
    }

    /**
     * Rang des étudiants ayant une moyenne (meilleure moyenne en premier).
     */
    private function classement(Semestre $semestre, Collection $etudiants, Collection $notes_par_etudiant): array
    {
        $moyennes = $etudiants
            ->mapWithKeys(fn ($etudiant) => [
                $etudiant->id => $this->bulletin(
                    $etudiant,
                    $semestre,
                    $notes_par_etudiant->get($etudiant->id, collect())
                )['moyenne'],
            ])
            ->filter(fn ($moyenne) => $moyenne !== null)
            ->sortDesc();

        $rangs = [];
        $rang = 0;
        $precedente = null;
        foreach ($moyennes as $id => $moyenne) {
            $rang++;
            $rangs[$id] = ($moyenne === $precedente) ? end($rangs) : $rang;
            $precedente = $moyenne;
        }

        return $rangs;
    }

    /** Libellé affiché sur les PDF (reflete la règle « meilleure session »). */
    private function libelleSession(): string
    {
        return 'Normale / rattrapage (meilleure note)';
    }

    /**
     * Valide les paramètres GET des exports.
     * En cas d'erreur, renvoie vers la page formulaires (pas le tableau de bord).
     */
    private function validerParametresExport(Request $request, array $regles): void
    {
        try {
            $request->validate($regles);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('exports.index'));
        }
    }

    private function mention(?float $moyenne): string
    {
        return match (true) {
            $moyenne === null => '—',
            $moyenne >= 16    => 'Très bien',
            $moyenne >= 14    => 'Bien',
            $moyenne >= 12    => 'Assez bien',
            $moyenne >= 10    => 'Passable',
            default           => '—',
        };
    }

    private function historique(string $type, string $format, Semestre $semestre): void
    {
        DB::table('exports')->insert([
            'user_id'             => auth()->id(),
            'type'                => $type,
            'format'              => $format,
            'niveau_id'           => $semestre->niveau_id,
            'semestre_id'         => $semestre->id,
            'annee_academique_id' => AnneeAcademique::courante()?->id,
            'session'             => 'normale',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);
        Audit::log('export_'.$type, null, null, ['semestre' => $semestre->code, 'format' => $format]);
    }
}
