<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained('etudiants')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques');
            $table->foreignId('feuille_note_id')->nullable()->constrained('feuilles_notes')->nullOnDelete();
            $table->enum('session', ['normale', 'rattrapage'])->default('normale');

            // Notes sur 20
            $table->decimal('note_devoir', 4, 2)->nullable();
            $table->decimal('note_tp', 4, 2)->nullable();
            $table->decimal('note_cc', 4, 2)->nullable();
            $table->decimal('note_examen', 4, 2)->nullable();
            $table->decimal('moyenne', 4, 2)->nullable();

            // Workflow de validation
            $table->enum('statut', ['brouillon', 'soumis', 'valide', 'rejete', 'verrouille'])->default('brouillon');
            $table->string('motif_rejet')->nullable();
            $table->boolean('corrige_manuellement')->default(false);    // correction après erreur OCR
            $table->foreignId('saisi_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Un étudiant n'a qu'une note par module, année et session (évite les doublons)
            $table->unique(['etudiant_id', 'module_id', 'annee_academique_id', 'session'], 'notes_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
