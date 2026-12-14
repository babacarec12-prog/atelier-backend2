<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Validation par l'enseignant, le chef de filière puis le responsable pédagogique
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feuille_note_id')->constrained('feuilles_notes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->enum('etape', ['enseignant', 'chef_filiere', 'responsable_pedagogique']);
            $table->enum('decision', ['valide', 'rejete']);
            $table->text('commentaire')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('validations');
    }
};
