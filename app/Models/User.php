<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['prenom', 'nom', 'email', 'telephone', 'role', 'departement_id', 'password', 'actif'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    public const ROLES = [
        'administrateur' => 'Administrateur',
        'scolarite'      => 'Scolarité',
        'chef_filiere'   => 'Chef de filière',
        'enseignant'     => 'Enseignant',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'  => 'datetime',
            'derniere_connexion' => 'datetime',
            'password'           => 'hashed',
            'actif'              => 'boolean',
        ];
    }

    public function getNomCompletAttribute(): string
    {
        return $this->prenom.' '.$this->nom;
    }

    public function getLibelleRoleAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function aRole(string ...$roles): bool
    {
        return in_array($this->role, $roles);
    }

    public function departement()
    {
        return $this->belongsTo(Departement::class);
    }
}
