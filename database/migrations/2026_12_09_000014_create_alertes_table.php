<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Alertes du tableau de bord : notes manquantes, doublons, incohérences...
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertes', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['note_manquante', 'doublon', 'incoherence', 'moyenne_critique', 'fichier_corrompu']);
            $table->string('message');
            $table->foreignId('module_id')->nullable()->constrained('modules')->cascadeOnDelete();
            $table->foreignId('feuille_note_id')->nullable()->constrained('feuilles_notes')->cascadeOnDelete();
            $table->boolean('resolue')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertes');
    }
};
