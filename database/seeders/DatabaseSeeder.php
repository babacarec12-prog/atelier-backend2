<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Point d'entrée des seeders.
 * Ordre important : la référence (année, filière…) avant la démo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ReferenceSeeder::class, // année, département, filière, niveaux
            DemoSeeder::class,      // comptes, modules, étudiants, notes
        ]);
    }
}
