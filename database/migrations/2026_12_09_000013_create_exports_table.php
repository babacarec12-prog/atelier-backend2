<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Historique des exports (PV, bulletins, Excel, rapports)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->enum('type', ['releve_notes', 'pv_deliberation', 'bulletin', 'liste_etudiants', 'donnees_brutes', 'rapport_statistique']);
            $table->enum('format', ['pdf', 'xlsx', 'csv']);
            $table->foreignId('niveau_id')->nullable()->constrained('niveaux')->nullOnDelete();
            $table->foreignId('semestre_id')->nullable()->constrained('semestres')->nullOnDelete();
            $table->foreignId('annee_academique_id')->nullable()->constrained('annees_academiques')->nullOnDelete();
            $table->enum('session', ['normale', 'rattrapage'])->nullable();
            $table->json('champs')->nullable();           // champs inclus (moyenne, crédits, décision...)
            $table->string('chemin_fichier')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};
