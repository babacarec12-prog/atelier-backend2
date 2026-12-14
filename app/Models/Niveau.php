<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Niveau extends Model
{
    protected $table = 'niveaux';

    protected $fillable = ['filiere_id', 'code', 'libelle'];

    public function filiere()
    {
        return $this->belongsTo(Filiere::class);
    }

    public function semestres()
    {
        return $this->hasMany(Semestre::class)->orderBy('code');
    }

    public function etudiants()
    {
        return $this->hasMany(Etudiant::class);
    }
}
