<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $fillable = [
        'email',
        'password',
    ];

    protected $table = 'users';

    public $timestamps = false;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // L'usuari participa en aquest projecte?
    public function esMembre(int $projecteId): bool
    {
        return Projecte_Usuari::where('projecte_id', $projecteId)
            ->where('users_id', $this->id)
            ->exists();
    }

    // L'usuari és l'administrador d'aquest projecte?
    public function esAdmin(int $projecteId): bool
    {
        $rolAdmin = Rols::where('nom', 'Administrador')->value('id');

        return Projecte_Usuari::where('projecte_id', $projecteId)
            ->where('users_id', $this->id)
            ->where('rols_id', $rolAdmin)
            ->exists();
    }

    // L'usuari és administrador d'almenys un projecte?
    public function esAdminDeAlgun(): bool
    {
        $rolAdmin = Rols::where('nom', 'Administrador')->value('id');

        return Projecte_Usuari::where('users_id', $this->id)
            ->where('rols_id', $rolAdmin)
            ->exists();
    }
}
