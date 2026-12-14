<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    protected $fillable = [
        'etudiant_id', 'module_id', 'annee_academique_id', 'feuille_note_id', 'session',
        'note_devoir', 'note_tp', 'note_cc', 'note_examen', 'moyenne',
        'statut', 'motif_rejet', 'corrige_manuellement', 'saisi_par',
    ];

    public const STATUTS = [
        'brouillon'  => 'Brouillon',
        'soumis'     => 'Soumis',
        'valide'     => 'Validé',
        'rejete'     => 'Rejeté',
        'verrouille' => 'Verrouillé',
    ];

    public const COULEURS = [
        'brouillon'  => 'bg-gray-100 text-gray-700',
        'soumis'     => 'bg-amber-100 text-amber-700',
        'valide'     => 'bg-green-100 text-green-700',
        'rejete'     => 'bg-red-100 text-red-700',
        'verrouille' => 'bg-blue-100 text-blue-700',
    ];

    // La moyenne est recalculée automatiquement à chaque enregistrement
    protected static function booted(): void
    {
        static::saving(function (Note $note) {
            $note->moyenne = self::calculerMoyenne($note->note_devoir, $note->note_tp, $note->note_cc, $note->note_examen);
        });
    }

    // Moyenne = 40 % contrôle continu (moyenne devoir, TP, CC) + 60 % examen
    public static function calculerMoyenne($devoir, $tp, $cc, $examen): ?float
    {
        $continu = array_values(array_filter([$devoir, $tp, $cc], fn ($n) => $n !== null && $n !== ''));
        $moyenneContinu = count($continu) ? array_sum($continu) / count($continu) : null;

        if ($examen === null || $examen === '') {
            return $moyenneContinu !== null ? round($moyenneContinu, 2) : null;
        }
        if ($moyenneContinu === null) {
            return round((float) $examen, 2);
        }

        return round($moyenneContinu * 0.4 + $examen * 0.6, 2);
    }

    public function modifiable(): bool
    {
        return in_array($this->statut, ['brouillon', 'rejete']);
    }

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
