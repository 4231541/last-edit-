<?php

namespace Database\Factories\core;

use App\Models\core\Appointment;
use App\Models\core\Doctor;
use App\Models\core\Patient;
use App\Models\core\PatientHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PatientHistory>
 */
class PatientHistoryFactory extends Factory
{
    protected $model = PatientHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'visit_id' => Appointment::factory(),
            'doctor_id' => Doctor::factory(),
            'history_text' => $this->faker->sentence(),
        ];
    }
}
