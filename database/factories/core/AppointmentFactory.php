<?php

namespace Database\Factories\core;

use App\Models\core\Appointment;
use App\Models\core\Clinic;
use App\Models\core\Doctor;
use App\Models\core\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'clinic_id' => Clinic::factory(),
            'appointment_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => Appointment::STATUS_CONFIRMED,
            'source' => 'clinic',
            'is_paid' => false,
        ];
    }
}
