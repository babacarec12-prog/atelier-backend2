<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Semestre extends Model
{
    protected $fillable = ['niveau_id', 'code', 'libelle'];

    public function niveau()
    {
        return $this->belongsTo(Niveau::class);
    }

    public function modules()
    {
        return $this->hasMany(Module::class)->orderBy('code');
    }
}
