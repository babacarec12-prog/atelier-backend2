<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Feuilles de notes scannées / importées (PDF, images, photos mobile) + OCR
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feuilles_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->foreignId('annee_academique_id')->constrained('annees_academiques');
            $table->foreignId('enseignant_id')->constrained('users');   // qui a déposé le scan
            $table->enum('session', ['normale', 'rattrapage'])->default('normale');
            $table->date('date_examen')->nullable();

            // Fichier source
            $table->string('nom_fichier');
            $table->string('chemin_fichier');
            $table->enum('type_fichier', ['pdf', 'jpg', 'png']);
            $table->unsignedBigInteger('taille')->nullable();           // en octets
            $table->enum('source', ['scanner', 'mobile', 'upload'])->default('upload');
            $table->boolean('chiffre')->default(true);                  // document chiffré

            // Traitement OCR
            $table->enum('statut_ocr', ['en_attente', 'en_cours', 'termine', 'erreur'])->default('en_attente');
            $table->longText('texte_ocr')->nullable();
            $table->string('message_erreur')->nullable();               // ex : scan illisible

            // Workflow : Brouillon → Soumis → Validé → Verrouillé
            $table->enum('statut', ['brouillon', 'soumis', 'valide', 'verrouille'])->default('brouillon');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feuilles_notes');
    }
};
