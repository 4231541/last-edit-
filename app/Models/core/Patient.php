<?php

namespace App\Models\core;

use App\Models\Traits\BelongsToClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected $table = 'patients';

    public const GENDER_MALE = 'male';

    public const GENDER_FEMALE = 'female';

    protected $fillable = [
        'user_id',
        'full_name',
        'english_name',
        'phone',
        'ssn',
        'birth_date',
        'age',
        'gender',
        'nationality',
        'address',
        'email',
        'company',
        'policy_name',
        'class',
        'card_no',
        'status',
        'clinic_id',
        // Medical profile fields (patient portal)
        'blood_type',
        'chronic_diseases',
        'allergies',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PatientHistory::class)->latest();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'age' => 'integer',
            'status' => 'string',
        ];
    }
}
