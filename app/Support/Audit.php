<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Journal d'audit : qui a fait quoi, quand et pourquoi
class Audit
{
    public static function log(string $action, ?Model $cible = null, ?array $avant = null, ?array $apres = null, ?string $motif = null): void
    {
        DB::table('journal_audit')->insert([
            'user_id'           => auth()->id(),
            'action'            => $action,
            'cible_type'        => $cible ? class_basename($cible) : null,
            'cible_id'          => $cible?->getKey(),
            'anciennes_valeurs' => $avant ? json_encode($avant, JSON_UNESCAPED_UNICODE) : null,
            'nouvelles_valeurs' => $apres ? json_encode($apres, JSON_UNESCAPED_UNICODE) : null,
            'motif'             => $motif,
            'adresse_ip'        => request()->ip(),
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    }
}
