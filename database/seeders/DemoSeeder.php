<?php

namespace Database\Seeders;

use App\Models\AnneeAcademique;
use App\Models\Departement;
use App\Models\Etudiant;
use App\Models\FeuilleNote;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\Semestre;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Jeu de données riche pour tester tous les écrans.
 *
 * Mot de passe de tous les comptes : Uahb@2026
 *
 * Contenu typique :
 * - plusieurs rôles (+ 2e enseignant, compte désactivé)
 * - L2 + L3 Génie Logiciel, modules S3–S6
 * - ~20 étudiants, notes dans tous les statuts
 * - quelques rattrapages, scans (fichiers factices), historique exports
 */
class DemoSeeder extends Seeder
{
    public const MOT_DE_PASSE = 'Uahb@2026';

    public function run(): void
    {
        mt_srand(2026);

        $departement_info = Departement::where('code', 'INFO')->value('id');
        $annee = AnneeAcademique::exigee();
        $users = $this->creerComptes($departement_info);

        $filiere_gl = Filiere::where('code', 'GL')->first();
        $filiere_si = Filiere::where('code', 'SI')->first();
        $filiere_gl->update(['responsable_id' => $users['chef_filiere']->id]);
        $filiere_si->update(['responsable_id' => $users['chef_filiere']->id]);

        $l2 = Niveau::where('filiere_id', $filiere_gl->id)->where('code', 'L2')->first();
        $l3 = Niveau::where('filiere_id', $filiere_gl->id)->where('code', 'L3')->first();

        $semestres = $this->creerSemestresEtModules($filiere_gl, $l2, $l3, $users);
        $etudiants_l3 = $this->creerEtudiants($l3, $annee, $this->listeEtudiantsL3());
        $etudiants_l2 = $this->creerEtudiants($l2, $annee, $this->listeEtudiantsL2());

        $this->creerNotesL3($etudiants_l3, $semestres, $annee, $users);
        $this->creerNotesL2($etudiants_l2, $semestres['s3'], $semestres['s4'], $annee, $users);
        $this->creerFeuilles($semestres, $annee, $users);
        $this->creerHistoriqueExports($l3, $semestres['s5'], $annee, $users);
        $this->creerEntreesJournal($users);
    }

    /** Comptes de connexion (un par rôle + variantes utiles aux tests). */
    private function creerComptes(int $departement_id): array
    {
        $comptes = [
            ['admin@uahb.sn', 'Admin', 'PRINCIPAL', 'administrateur'],
            ['scolarite@uahb.sn', 'Awa', 'DIOP', 'scolarite'],
            ['chef.gl@uahb.sn', 'Moussa', 'NDIAYE', 'chef_filiere'],
            ['enseignant@uahb.sn', 'Fatou', 'SARR', 'enseignant'],
            ['enseignant2@uahb.sn', 'Ibrahima', 'KANE', 'enseignant'],
            ['inactif@uahb.sn', 'Compte', 'INACTIF', 'enseignant'],
        ];

        $users = [];
        foreach ($comptes as [$email, $prenom, $nom, $role]) {
            $cle = $email === 'enseignant2@uahb.sn' ? 'enseignant2' : ($email === 'inactif@uahb.sn' ? 'inactif' : $role);
            $users[$cle] = User::updateOrCreate(
                ['email' => $email],
                [
                    'prenom'         => $prenom,
                    'nom'            => $nom,
                    'role'           => $role,
                    'departement_id' => $departement_id,
                    'telephone'      => '77'.str_pad((string) mt_rand(1000000, 9999999), 7, '0'),
                    'password'       => self::MOT_DE_PASSE,
                    'actif'          => $email !== 'inactif@uahb.sn',
                ]
            );
        }

        return $users;
    }

    /** Semestres S3–S6 + modules (responsables répartis entre les 2 enseignants). */
    private function creerSemestresEtModules(Filiere $filiere, Niveau $l2, Niveau $l3, array $users): array
    {
        $s3 = Semestre::firstOrCreate(['niveau_id' => $l2->id, 'code' => 'S3'], ['libelle' => 'Semestre 3']);
        $s4 = Semestre::firstOrCreate(['niveau_id' => $l2->id, 'code' => 'S4'], ['libelle' => 'Semestre 4']);
        $s5 = Semestre::firstOrCreate(['niveau_id' => $l3->id, 'code' => 'S5'], ['libelle' => 'Semestre 5']);
        $s6 = Semestre::firstOrCreate(['niveau_id' => $l3->id, 'code' => 'S6'], ['libelle' => 'Semestre 6']);

        $prof1 = $users['enseignant']->id;
        $prof2 = $users['enseignant2']->id;

        $definition = [
            // L2
            [$s3, 'INF-201', 'Programmation Orientée Objet', 3, 6, $prof1],
            [$s3, 'INF-202', 'Structures de Données', 3, 6, $prof2],
            [$s3, 'MAT-203', 'Algèbre Linéaire', 2, 5, $prof2],
            [$s4, 'INF-211', 'Systèmes d\'Exploitation', 3, 6, $prof1],
            [$s4, 'INF-212', 'Bases de Données', 3, 6, $prof1],
            [$s4, 'ANG-210', 'Anglais Scientifique', 1, 3, $prof2],
            // L3 S5
            [$s5, 'INF-301', 'Algorithmique Avancée', 3, 6, $prof1],
            [$s5, 'INF-302', 'Bases de Données Relationnelles', 3, 6, $prof1],
            [$s5, 'INF-303', 'Développement Web Backend', 2, 5, $prof2],
            [$s5, 'MAT-305', 'Probabilités et Statistiques', 2, 5, $prof2],
            [$s5, 'ANG-301', 'Anglais Technique', 1, 3, $prof2],
            [$s5, 'COM-301', 'Techniques de Communication', 1, 5, $prof1],
            // L3 S6
            [$s6, 'INF-311', 'Réseaux et Systèmes', 3, 6, $prof1],
            [$s6, 'INF-312', 'Génie Logiciel et UML', 3, 6, $prof2],
            [$s6, 'INF-313', 'Programmation Mobile', 2, 6, $prof1],
            [$s6, 'PRJ-310', 'Projet Tutoré', 3, 12, $prof1],
        ];

        $modules = [];
        foreach ($definition as [$semestre, $code, $intitule, $coef, $credits, $responsable_id]) {
            $modules[$code] = Module::updateOrCreate(
                ['code' => $code],
                [
                    'intitule'       => $intitule,
                    'filiere_id'     => $filiere->id,
                    'semestre_id'    => $semestre->id,
                    'responsable_id' => $responsable_id,
                    'coefficient'    => $coef,
                    'credits'        => $credits,
                    'statut'         => 'actif',
                    'cloture'        => false,
                ]
            );
        }

        // Un module archivé (pour tester les filtres / listes)
        Module::updateOrCreate(
            ['code' => 'INF-000'],
            [
                'intitule'       => 'Introduction (archivé)',
                'filiere_id'     => $filiere->id,
                'semestre_id'    => $s3->id,
                'responsable_id' => $prof2,
                'coefficient'    => 1,
                'credits'        => 2,
                'statut'         => 'archive',
            ]
        );

        return compact('s3', 's4', 's5', 's6') + ['modules' => $modules];
    }

    private function listeEtudiantsL3(): array
    {
        return [
            ['2023-0492', 'Alioune', 'DIALLO', 'A', '2002-03-12'],
            ['2023-0105', 'Mariama', 'BA', 'A', '2001-11-05'],
            ['2023-0881', 'Cheikh', 'FALL', 'B', '2002-07-21'],
            ['2023-0112', 'Khady', 'SECK', 'B', '2003-01-18'],
            ['2023-0334', 'Ibrahima', 'GUEYE', 'A', '2002-09-30'],
            ['2023-0457', 'Aminata', 'NDOYE', 'B', '2001-05-14'],
            ['2023-0520', 'Ousmane', 'CISSE', 'A', '2002-12-02'],
            ['2023-0618', 'Ndeye', 'MBAYE', 'B', '2003-04-08'],
            ['2023-0701', 'Modou', 'SARR', 'A', '2002-08-19'],
            ['2023-0722', 'Aissatou', 'DIOP', 'B', '2001-10-27'],
            ['2023-0803', 'Pape', 'THIAM', 'A', '2002-02-11'],
            ['2023-0815', 'Fatou', 'KANE', 'B', '2003-06-03'],
        ];
    }

    private function listeEtudiantsL2(): array
    {
        return [
            ['2024-0001', 'Abdoulaye', 'SOW', 'A', '2004-01-15'],
            ['2024-0002', 'Rama', 'FAYE', 'A', '2004-03-22'],
            ['2024-0003', 'Moussa', 'DIA', 'B', '2003-09-09'],
            ['2024-0004', 'Bineta', 'LO', 'B', '2004-05-28'],
            ['2024-0005', 'Serigne', 'NDIAYE', 'A', '2004-07-01'],
            ['2024-0006', 'Astou', 'GUEYE', 'B', '2003-12-16'],
            ['2024-0007', 'Moussa', 'CAMARA', 'A', '2004-02-20'],
            ['2024-0008', 'Khadija', 'BA', 'B', '2004-08-11'],
        ];
    }

    private function creerEtudiants(Niveau $niveau, AnneeAcademique $annee, array $definition): array
    {
        $liste = [];
        foreach ($definition as [$matricule, $prenom, $nom, $groupe, $naissance]) {
            $liste[] = Etudiant::updateOrCreate(
                ['matricule' => $matricule],
                [
                    'prenom'              => $prenom,
                    'nom'                 => $nom,
                    'groupe'              => 'Groupe '.$groupe,
                    'email'               => strtolower($prenom.'.'.$nom).'@etu.uahb.sn',
                    'date_naissance'      => $naissance,
                    'niveau_id'           => $niveau->id,
                    'annee_academique_id' => $annee->id,
                ]
            );
        }

        return $liste;
    }

    /**
     * L3 : S5 quasi complet (validé / verrouillé / quelques rattrapages),
     * S6 mixte (brouillon, soumis, rejeté, validé) — idéal pour validation & exports.
     */
    private function creerNotesL3(array $etudiants, array $semestres, AnneeAcademique $annee, array $users): void
    {
        $modules = $semestres['modules'];
        $s5_id = $semestres['s5']->id;
        $profils = [15, 12, 16.5, 9, 13, 11, 7.5, 14, 10.5, 17, 8, 12.5];

        foreach ($etudiants as $index => $etudiant) {
            $niveau = $profils[$index % count($profils)];

            foreach ($modules as $code => $module) {
                $est_s5 = $module->semestre_id === $s5_id;
                if (! $est_s5 && $code === 'PRJ-310' && $index >= 8) {
                    continue; // projet pas encore saisi pour une partie de la promo
                }

                if ($est_s5) {
                    // Première moitié verrouillée, reste validée
                    $statut = $index < 6 ? 'verrouille' : 'valide';
                } else {
                    // S6 : cycle de statuts pour exercer la page Validation
                    $statut = match ($index % 5) {
                        0 => 'brouillon',
                        1 => 'soumis',
                        2 => 'soumis',
                        3 => 'rejete',
                        default => 'valide',
                    };
                    if ($code === 'PRJ-310') {
                        $statut = $index % 2 ? 'brouillon' : 'soumis';
                    }
                }

                $note = $this->enregistrerNote(
                    $etudiant,
                    $module,
                    $annee,
                    'normale',
                    $niveau,
                    $statut,
                    $users['enseignant']->id,
                    $statut === 'rejete' ? 'Notes incomplètes sur le scan' : null
                );

                // Rattrapage pour les plus faibles sur 2 modules S5
                if ($est_s5 && $niveau < 10 && in_array($code, ['INF-301', 'MAT-305'], true)) {
                    $this->enregistrerNote(
                        $etudiant,
                        $module,
                        $annee,
                        'rattrapage',
                        $niveau + 3,
                        'valide',
                        $users['enseignant']->id
                    );
                }

                unset($note);
            }
        }
    }

    /** L2 : notes S3 validées, S4 en cours (soumis / brouillon). */
    private function creerNotesL2(array $etudiants, Semestre $s3, Semestre $s4, AnneeAcademique $annee, array $users): void
    {
        $modules_s3 = Module::where('semestre_id', $s3->id)->where('statut', 'actif')->get();
        $modules_s4 = Module::where('semestre_id', $s4->id)->where('statut', 'actif')->get();
        $profils = [11, 13, 9, 15, 12, 10, 14, 8];

        foreach ($etudiants as $index => $etudiant) {
            $niveau = $profils[$index % count($profils)];
            foreach ($modules_s3 as $module) {
                $this->enregistrerNote($etudiant, $module, $annee, 'normale', $niveau, 'valide', $users['enseignant2']->id);
            }
            foreach ($modules_s4 as $module) {
                $statut = $index % 2 ? 'soumis' : 'brouillon';
                $this->enregistrerNote($etudiant, $module, $annee, 'normale', $niveau, $statut, $users['enseignant2']->id);
            }
        }
    }

    private function enregistrerNote(
        Etudiant $etudiant,
        Module $module,
        AnneeAcademique $annee,
        string $session,
        float $niveau,
        string $statut,
        int $saisi_par,
        ?string $motif = null
    ): Note {
        $tirer = fn () => max(0, min(20, round(($niveau + mt_rand(-30, 30) / 10) * 4) / 4));

        return Note::updateOrCreate(
            [
                'etudiant_id'         => $etudiant->id,
                'module_id'           => $module->id,
                'annee_academique_id' => $annee->id,
                'session'             => $session,
            ],
            [
                'note_devoir' => $tirer(),
                'note_tp'     => $tirer(),
                'note_cc'     => $tirer(),
                'note_examen' => $tirer(),
                'statut'      => $statut,
                'motif_rejet' => $motif,
                'saisi_par'   => $saisi_par,
            ]
        );
    }

    /** Scans factices (fichiers locaux) pour importation / liens validation. */
    private function creerFeuilles(array $semestres, AnneeAcademique $annee, array $users): void
    {
        $exemples = [
            [$semestres['modules']['INF-301'], 'scan_INF-301_session_normale.pdf', 'termine', 'brouillon'],
            [$semestres['modules']['INF-302'], 'scan_INF-302_groupe_A.pdf', 'termine', 'soumis'],
            [$semestres['modules']['INF-311'], 'scan_INF-311_brouillon.pdf', 'en_attente', 'brouillon'],
            [$semestres['modules']['INF-312'], 'scan_illisible.jpg', 'erreur', 'brouillon'],
            [$semestres['modules']['INF-201'], 'scan_INF-201_L2.pdf', 'termine', 'valide'],
        ];

        foreach ($exemples as [$module, $nom, $ocr, $statut]) {
            $chemin = "scans/{$annee->libelle}/module-{$module->id}/{$nom}";
            Storage::disk('local')->put($chemin, "%PDF-1.4 demo {$nom}");

            FeuilleNote::updateOrCreate(
                ['module_id' => $module->id, 'nom_fichier' => $nom],
                [
                    'annee_academique_id' => $annee->id,
                    'enseignant_id'       => $module->responsable_id ?? $users['enseignant']->id,
                    'session'             => 'normale',
                    'date_examen'         => now()->subDays(mt_rand(5, 40))->toDateString(),
                    'chemin_fichier'      => $chemin,
                    'type_fichier'        => str_ends_with($nom, '.jpg') ? 'jpg' : 'pdf',
                    'taille'              => Storage::disk('local')->size($chemin),
                    'source'              => 'upload',
                    'statut_ocr'          => $ocr,
                    'message_erreur'      => $ocr === 'erreur' ? 'Scan flou : impossible de lire les notes' : null,
                    'statut'              => $statut,
                ]
            );
        }
    }

    private function creerHistoriqueExports(Niveau $l3, Semestre $s5, AnneeAcademique $annee, array $users): void
    {
        foreach ([
            ['bulletin', 'pdf', $users['scolarite']->id],
            ['pv_deliberation', 'pdf', $users['administrateur']->id],
            ['donnees_brutes', 'csv', $users['chef_filiere']->id],
        ] as [$type, $format, $user_id]) {
            DB::table('exports')->updateOrInsert(
                [
                    'user_id'     => $user_id,
                    'type'        => $type,
                    'format'      => $format,
                    'semestre_id' => $s5->id,
                ],
                [
                    'niveau_id'           => $l3->id,
                    'annee_academique_id' => $annee->id,
                    'session'             => 'normale',
                    'created_at'          => now()->subDays(mt_rand(1, 10)),
                    'updated_at'          => now(),
                ]
            );
        }
    }

    private function creerEntreesJournal(array $users): void
    {
        // Quelques lignes visibles dans /journal (en plus de celles créées à l'usage)
        Audit::log('connexion', $users['administrateur']);
        Audit::log('connexion', $users['enseignant']);
        Audit::log('creation', $users['enseignant2'], null, [
            'email' => $users['enseignant2']->email,
            'role'  => 'enseignant',
        ]);
    }
}
