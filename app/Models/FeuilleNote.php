<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeuilleNote extends Model
{
    protected $table = 'feuilles_notes';

    protected $fillable = [
        'module_id', 'annee_academique_id', 'enseignant_id', 'session', 'date_examen',
        'nom_fichier', 'chemin_fichier', 'type_fichier', 'taille', 'source', 'chiffre',
        'statut_ocr', 'texte_ocr', 'message_erreur', 'statut',
    ];

    protected $casts = ['date_examen' => 'date'];

    /** Statuts du workflow de la feuille (distincts des notes). */
    public const STATUTS = [
        'brouillon'  => 'Brouillon',
        'soumis'     => 'Soumis',
        'valide'     => 'Validé',
        'verrouille' => 'Verrouillé',
    ];

    public const COULEURS = [
        'brouillon'  => 'bg-gray-100 text-gray-700',
        'soumis'     => 'bg-amber-100 text-amber-700',
        'valide'     => 'bg-green-100 text-green-700',
        'verrouille' => 'bg-blue-100 text-blue-700',
    ];

    /** États du traitement OCR (affichage informatif ; OCR réel hors scope). */
    public const STATUTS_OCR = [
        'en_attente' => 'OCR en attente',
        'en_cours'   => 'OCR en cours',
        'termine'    => 'OCR terminé',
        'erreur'     => 'OCR erreur',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function enseignant()
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }
}
