<?php

namespace App\Policies;

use App\Models\core\Appointment;
use App\Models\core\Patient;
use App\Models\core\PatientHistory;
use App\Models\User;

class PatientHistoryPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $this->canAccessPatient($user, $patient);
    }

    public function view(User $user, PatientHistory $patientHistory): bool
    {
        return $this->canAccessPatient($user, $patientHistory->patient);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $this->canAccessPatient($user, $patient);
    }

    public function bulkCreate(User $user, Appointment $visit): bool
    {
        $patient = $visit->patient;

        if (! $patient || ! $this->canAccessPatient($user, $patient)) {
            return false;
        }

        if ($user->doctor && (int) $visit->doctor_id !== (int) $user->doctor->id) {
            return $this->isAdmin($user);
        }

        return true;
    }

    private function canAccessPatient(User $user, Patient $patient): bool
    {
        if ($this->isAdmin($user)) {
            return $user->clinic_id === $patient->clinic_id
                || ($user->doctor?->clinics()->where('clinics.id', $patient->clinic_id)->exists() ?? false);
        }

        if ($user->doctor) {
            return $user->doctor->clinics()->where('clinics.id', $patient->clinic_id)->exists()
                && $patient->appointments()->where('doctor_id', $user->doctor->id)->exists();
        }

        return false;
    }

    private function isAdmin(User $user): bool
    {
        return in_array($user->role, ['admin', 'super_admin']);
    }
}
