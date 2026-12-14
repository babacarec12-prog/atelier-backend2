<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('niveaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filiere_id')->constrained('filieres')->cascadeOnDelete();
            $table->string('code');                       // ex : L1, L2, L3, M1, M2
            $table->string('libelle');                    // ex : Licence 3 - Génie Logiciel
            $table->timestamps();

            $table->unique(['filiere_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('niveaux');
    }
};
