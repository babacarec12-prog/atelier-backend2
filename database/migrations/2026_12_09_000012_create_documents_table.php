<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Documents associés à un département, une filière ou un module (programme, règlement, barème)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');               // documentable_type + documentable_id
            $table->string('titre');
            $table->enum('type', ['programme', 'reglement', 'bareme', 'autre'])->default('autre');
            $table->string('chemin_fichier');
            $table->foreignId('ajoute_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
