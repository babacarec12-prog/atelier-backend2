<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\FeuilleNote;
use App\Models\Module;
use App\Models\Note;
use Illuminate\Support\Facades\DB;

/**
 * Tableau de bord : indicateurs, répartition des moyennes, alertes, activité récente.
 */
class DashboardController extends Controller
{
    /**
     * Affiche le dashboard.
     * La vue reçoit : $stats, $repartition, $alertes, $activites.
     */
    public function __invoke()
    {
        $stats = [
            'etudiants'  => Etudiant::count(),
            'modules'    => Module::where('statut', 'actif')->count(),
            'feuilles'   => FeuilleNote::count(),
            'en_attente' => Note::where('statut', 'soumis')->count(),
            'validees'   => Note::whereIn('statut', ['valide', 'verrouille'])->count(),
        ];

        // Une seule requête pour toutes les tranches de moyennes
        $tranches = Note::query()
            ->whereNotNull('moyenne')
            ->selectRaw("
                sum(case when moyenne >= 0 and moyenne < 8 then 1 else 0 end) as t0_8,
                sum(case when moyenne >= 8 and moyenne < 10 then 1 else 0 end) as t8_10,
                sum(case when moyenne >= 10 and moyenne < 12 then 1 else 0 end) as t10_12,
                sum(case when moyenne >= 12 and moyenne < 14 then 1 else 0 end) as t12_14,
                sum(case when moyenne >= 14 and moyenne < 16 then 1 else 0 end) as t14_16,
                sum(case when moyenne >= 16 and moyenne <= 20 then 1 else 0 end) as t16_20
            ")
            ->first();

        $repartition = [
            '0-8'   => (int) ($tranches->t0_8 ?? 0),
            '8-10'  => (int) ($tranches->t8_10 ?? 0),
            '10-12' => (int) ($tranches->t10_12 ?? 0),
            '12-14' => (int) ($tranches->t12_14 ?? 0),
            '14-16' => (int) ($tranches->t14_16 ?? 0),
            '16-20' => (int) ($tranches->t16_20 ?? 0),
        ];

        $alertes = $this->calculerAlertes();

        $activites = DB::table('journal_audit')
            ->leftJoin('users', 'users.id', '=', 'journal_audit.user_id')
            ->select('journal_audit.*', 'users.prenom', 'users.nom')
            ->orderByDesc('journal_audit.id')
            ->limit(8)
            ->get();

        return view('dashboard', compact('stats', 'repartition', 'alertes', 'activites'));
    }

    /**
     * Alertes sans N+1 : agrégats notes / étudiants par module et par niveau.
     */
    private function calculerAlertes(): array
    {
        $modules = Module::with('semestre')->where('statut', 'actif')->get();
        if ($modules->isEmpty()) {
            return $this->alertesFichiers();
        }

        $ids_modules = $modules->pluck('id');
        $ids_niveaux = $modules->pluck('semestre.niveau_id')->filter()->unique();

        $nb_notes = Note::whereIn('module_id', $ids_modules)
            ->selectRaw('module_id, count(*) as total')
            ->groupBy('module_id')
            ->pluck('total', 'module_id');

        $moyennes = Note::whereIn('module_id', $ids_modules)
            ->selectRaw('module_id, avg(moyenne) as moyenne')
            ->groupBy('module_id')
            ->pluck('moyenne', 'module_id');

        $nb_etudiants = Etudiant::whereIn('niveau_id', $ids_niveaux)
            ->selectRaw('niveau_id, count(*) as total')
            ->groupBy('niveau_id')
            ->pluck('total', 'niveau_id');

        $alertes = [];
        foreach ($modules as $module) {
            $niveau_id = $module->semestre?->niveau_id;
            $effectif = (int) ($nb_etudiants[$niveau_id] ?? 0);
            $saisies = (int) ($nb_notes[$module->id] ?? 0);

            if ($effectif > $saisies) {
                $alertes[] = [
                    'warning',
                    'Notes manquantes',
                    "Module {$module->code} — {$module->intitule} : ".($effectif - $saisies).' note(s) non saisie(s).',
                ];
            }

            $moyenne = $moyennes[$module->id] ?? null;
            if ($moyenne !== null && (float) $moyenne < 8) {
                $alertes[] = [
                    'error',
                    'Moyenne critique',
                    "Module {$module->code} : la moyenne est de ".number_format((float) $moyenne, 2, ',', ' ').'/20.',
                ];
            }
        }

        return array_merge($alertes, $this->alertesFichiers());
    }

    /** Scans en erreur OCR. */
    private function alertesFichiers(): array
    {
        $alertes = [];
        foreach (FeuilleNote::where('statut_ocr', 'erreur')->get() as $feuille) {
            $alertes[] = [
                'error',
                'Fichier illisible',
                "Le scan « {$feuille->nom_fichier} » doit être renumérisé.",
            ];
        }

        return $alertes;
    }
}
