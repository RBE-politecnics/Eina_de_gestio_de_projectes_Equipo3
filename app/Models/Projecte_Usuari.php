<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Projecte_Usuari extends Model
{
    protected $table = 'projecte__usuaris';

    public $timestamps = false;

    protected $fillable = [
        'projecte_id',
        'users_id',
        'rols_id',
    ];

    public function usuari(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rols::class, 'rols_id');
    }
}
