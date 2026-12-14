<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estats extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'nom',
        'bloqueja',
    ];
}
