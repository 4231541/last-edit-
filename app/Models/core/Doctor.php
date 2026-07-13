<?php

namespace App\Models\core;

use App\Models\User;
use App\Services\TransliterationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    use HasFactory;

    protected $table = 'doctors';

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($doctor) {
            if (empty($doctor->arabic_name) && ! empty($doctor->name)) {
                $doctor->arabic_name = TransliterationService::enToAr($doctor->name);
            }
        });
    }

    protected $fillable = [
        'user_id',
        'name',
        'arabic_name',
        'email',
        'phone',
        'clinic_phones',
        'address',
        'governorate',
        'city',
        'specialty',
        'price',
        'followup_price',
        'photo_path',
        'status',
        'gender',
        'experience_years',
        'qualification',
        'bio',
        'gallery_images',
        'diagnostic_template',
    ];

    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'price' => 'decimal:2',
            'followup_price' => 'decimal:2',
            'gallery_images' => 'array',
            'diagnostic_template' => 'array',
            'clinic_phones' => 'array',
        ];
    }

    /**
     * Returns a flat deduplicated list of doctor-level clinic phones.
     *
     * @return array<string>
     */
    public function clinicPhonesList(): array
    {
        $list = [];
        foreach ($this->clinic_phones ?? [] as $p) {
            $p = trim($p);
            if ($p !== '') {
                $list[] = $p;
            }
        }

        return array_values(array_unique($list));
    }

    /**
     * Returns the doctor's name in the active app locale.
     * Falls back to English name if no Arabic name is stored.
     */
    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() === 'ar' && ! empty($this->arabic_name)) {
            return $this->arabic_name;
        }

        return $this->name;
    }

    /**
     * Get the user that owns the doctor.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The clinics that belong to the doctor.
     */
    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_doctor')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Check if the doctor is an admin in a specific clinic.
     */
    public function isClinicAdmin(int|string $clinicId): bool
    {
        return $this->clinics()
            ->where('clinics.id', $clinicId)
            ->wherePivot('role', 'admin')
            ->exists();
    }

    /**
     * Get the schedules for the doctor.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    /**
     * Get the services for the doctor.
     */
    public function services(): HasMany
    {
        return $this->hasMany(DoctorService::class);
    }

    /**
     * Get the appointments for the doctor.
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function patientHistories(): HasMany
    {
        return $this->hasMany(PatientHistory::class);
    }

    /**
     * Get the ratings for the doctor.
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }
}
