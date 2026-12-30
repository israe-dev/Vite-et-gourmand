<?php

namespace App\Models;

use App\Enums\RoleUtilisateur;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Utilisateur extends Authenticatable
{
    protected $table = 'utilisateurs';

    // role_id et actif sont absents : seul le serveur les fixe.
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'telephone',
        'adresse',
        'code_postal',
        'ville',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'actif' => 'boolean',
        'anonymise_le' => 'datetime',
    ];

    // Le rôle est vérifié à chaque page privée : il est chargé avec le compte.
    protected $with = ['role'];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function aRole(RoleUtilisateur ...$roles): bool
    {
        return in_array($this->role->code, $roles, true);
    }
}
