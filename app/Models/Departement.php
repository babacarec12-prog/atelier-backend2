<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Departement extends Model
{
    protected $fillable = ['code', 'nom', 'description', 'chef_id'];

    public function filieres()
    {
        return $this->hasMany(Filiere::class);
    }
}
