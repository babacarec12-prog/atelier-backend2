<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etudiants', function (Blueprint $table) {
            $table->id();
            $table->string('matricule')->unique();        // ex : 2023-0492
            $table->string('prenom');
            $table->string('nom');
            $table->string('email')->nullable()->unique();
            $table->date('date_naissance')->nullable();
            $table->string('groupe')->nullable();         // ex : Groupe A
            $table->foreignId('niveau_id')->constrained('niveaux')->cascadeOnDelete();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques');
            $table->timestamps();
        });

        // Inscription des étudiants aux modules
        Schema::create('etudiant_module', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained('etudiants')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques');
            $table->timestamps();

            $table->unique(['etudiant_id', 'module_id', 'annee_academique_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etudiant_module');
        Schema::dropIfExists('etudiants');
    }
};
