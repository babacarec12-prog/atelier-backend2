<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnneeAcademique extends Model
{
    protected $table = 'annees_academiques';

    protected $fillable = ['libelle', 'date_debut', 'date_fin', 'en_cours'];

    /**
     * Retourne l'année marquée « en cours », ou à défaut la plus récente.
     * Peut être null s'il n'y a aucune année en base.
     */
    public static function courante(): ?self
    {
        return static::where('en_cours', true)->first()
            ?? static::orderByDesc('libelle')->first();
    }

    /**
     * Même chose que courante(), mais obligatoire.
     * Utilisé pour notes / imports : sans année, on arrête avec un message clair.
     */
    public static function exigee(): self
    {
        $annee = static::courante();

        abort_if(
            $annee === null,
            422,
            "Aucune année académique n'est configurée. Contactez l'administrateur."
        );

        return $annee;
    }
}
