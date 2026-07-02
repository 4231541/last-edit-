<?php

namespace App\Models\core;

use Illuminate\Database\Eloquent\Model;

class FavoriteInvestigation extends Model
{
    protected $fillable = [
        'doctor_id',
        'name',
        'type',
        'notes',
    ];
}
