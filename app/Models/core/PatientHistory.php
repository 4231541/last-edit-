<?php

namespace App\Models\core;

use Database\Factories\core\PatientHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientHistory extends Model
{
    /** @use HasFactory<PatientHistoryFactory> */
    use HasFactory;

    protected static function newFactory(): PatientHistoryFactory
    {
        return PatientHistoryFactory::new();
    }

    protected $table = 'patient_histories';

    protected $fillable = [
        'patient_id',
        'visit_id',
        'doctor_id',
        'history_text',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'visit_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
