<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Département → Filière → Niveau → Module → Étudiants
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departements', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();             // ex : INFO
            $table->string('nom');
            $table->text('description')->nullable();
            // Administrateur / chef du département
            $table->foreignId('chef_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Un utilisateur appartient à un département
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('departement_id')->nullable()->after('role')
                  ->constrained('departements')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('departement_id');
        });
        Schema::dropIfExists('departements');
    }
};
