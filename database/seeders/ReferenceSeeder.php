<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Données de référence (catalogue académique de base).
 * Sans cela, les formulaires n'ont rien à proposer dans les listes.
 */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Deux années : une courante + une archivée (filtres / historique)
        DB::table('annees_academiques')->updateOrInsert(
            ['libelle' => '2024-2025'],
            [
                'date_debut' => '2024-10-01',
                'date_fin'   => '2025-07-31',
                'en_cours'   => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        DB::table('annees_academiques')->updateOrInsert(
            ['libelle' => '2025-2026'],
            [
                'date_debut' => '2025-10-01',
                'date_fin'   => '2026-07-31',
                'en_cours'   => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        // Départements
        foreach ([
            ['INFO', 'Informatique'],
            ['MATH', 'Mathématiques'],
        ] as [$code, $nom]) {
            DB::table('departements')->updateOrInsert(
                ['code' => $code],
                ['nom' => $nom, 'created_at' => $now, 'updated_at' => $now]
            );
        }
        $info_id = DB::table('departements')->where('code', 'INFO')->value('id');
        $math_id = DB::table('departements')->where('code', 'MATH')->value('id');

        // Filières
        foreach ([
            ['GL', $info_id, 'Génie Logiciel'],
            ['SI', $info_id, 'Systèmes d\'Information'],
            ['MA', $math_id, 'Mathématiques Appliquées'],
        ] as [$code, $departement_id, $nom]) {
            DB::table('filieres')->updateOrInsert(
                ['code' => $code],
                [
                    'departement_id' => $departement_id,
                    'nom'            => $nom,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]
            );
        }

        // Niveaux L1–L3 pour chaque filière
        $filieres = DB::table('filieres')->get(['id', 'code', 'nom']);
        foreach ($filieres as $filiere) {
            foreach (['L1' => 'Licence 1', 'L2' => 'Licence 2', 'L3' => 'Licence 3'] as $code => $libelle) {
                DB::table('niveaux')->updateOrInsert(
                    ['filiere_id' => $filiere->id, 'code' => $code],
                    [
                        'libelle'    => "{$libelle} - {$filiere->nom}",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }
}
