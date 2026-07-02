<?php

namespace App\Models\core;

use Illuminate\Database\Eloquent\Model;

class SuggestionRule extends Model
{
    protected $fillable = [
        'doctor_id',
        'trigger_type',
        'trigger_value',
        'suggestion_type',
        'suggestion_data',
    ];

    protected function casts(): array
    {
        return [
            'suggestion_data' => 'array',
        ];
    }
}
