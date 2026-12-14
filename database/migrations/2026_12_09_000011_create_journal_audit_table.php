<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Historique complet : qui a modifié quoi, quand et pourquoi
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');                     // creation, modification, suppression, validation, connexion...
            $table->nullableMorphs('cible');              // cible_type + cible_id (note, module, filière...)
            $table->json('anciennes_valeurs')->nullable();
            $table->json('nouvelles_valeurs')->nullable();
            $table->string('motif')->nullable();          // pourquoi
            $table->string('adresse_ip', 45)->nullable();
            $table->timestamps();                         // quand
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_audit');
    }
};
