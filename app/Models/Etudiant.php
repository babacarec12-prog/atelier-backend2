<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Etudiant extends Model
{
    protected $table = 'etudiants';

    protected $fillable = [
        'matricule', 'prenom', 'nom', 'email', 'date_naissance',
        'groupe', 'niveau_id', 'annee_academique_id',
    ];

    protected $casts = ['date_naissance' => 'date'];

    public function niveau()
    {
        return $this->belongsTo(Niveau::class);
    }

    public function annee()
    {
        return $this->belongsTo(AnneeAcademique::class, 'annee_academique_id');
    }

    public function notes()
    {
        return $this->hasMany(Note::class);
    }

    public function getNomCompletAttribute(): string
    {
        return $this->prenom.' '.mb_strtoupper($this->nom);
    }
}
