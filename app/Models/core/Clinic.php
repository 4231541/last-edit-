<?php

namespace App\Models\core;

use App\Models\saas\Subscription;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Clinic extends Model
{
    use HasFactory;

    protected $table = 'clinics';

    protected $fillable = [
        'name',
        'address',
        'status',
        'primary_color',
        'logo',
        'phone',
        'phones',
    ];

    protected function casts(): array
    {
        return [
            'phones' => 'array',
        ];
    }

    /**
     * Returns a flat list of all phone numbers (legacy + multi-phone).
     *
     * @return array<string>
     */
    public function phonesList(): array
    {
        $list = [];
        if (! empty($this->phone)) {
            $list[] = $this->phone;
        }
        foreach ($this->phones ?? [] as $p) {
            if (! empty($p) && $p !== $this->phone) {
                $list[] = $p;
            }
        }

        return array_values(array_unique($list));
    }

    public function primaryColor(): string
    {
        return $this->primary_color ?? '#1a56c8';
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', Subscription::STATUS_ACTIVE)
            ->latestOfMany();
    }

    public function isExpired(): bool
    {
        return $this->end_at && $this->end_at->isPast();
    }

    /**
     * The doctors that belong to the clinic.
     */
    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(Doctor::class, 'clinic_doctor')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
