<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();             // ex : INF-204
            $table->string('intitule');                   // ex : Bases de Données
            $table->foreignId('filiere_id')->constrained('filieres')->cascadeOnDelete();
            $table->foreignId('semestre_id')->constrained('semestres')->cascadeOnDelete();
            // Responsable / enseignant du module
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('coefficient', 4, 2)->default(1);
            $table->unsignedTinyInteger('credits')->default(0);   // crédits ECTS
            $table->enum('statut', ['actif', 'en_attente', 'archive'])->default('actif');
            $table->boolean('cloture')->default(false);           // module clôturé ou non
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
