<?php

namespace App\Http\Controllers\Api\v1\Patient;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\ConsultationResource;
use App\Models\core\Appointment;
use App\Models\core\Consultation;
use App\Models\Scopes\ClinicScope;
use App\Services\AppointmentService;
use App\Support\PrescriptionPresenter;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientPortalController extends Controller
{
    use HttpResponses;

    /**
     * GET /api/patient/appointments/{id}/consultation
     * Return the consultation linked to one of the patient's appointments.
     */
    public function consultation(int $appointmentId, Request $request): JsonResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return $this->error('Patient profile not found.', 404);
        }

        // Verify the appointment belongs to this patient
        $appointment = Appointment::withoutGlobalScope(ClinicScope::class)
            ->where('id', $appointmentId)
            ->where('patient_id', $patient->id)
            ->firstOrFail();

        $consultation = Consultation::withoutGlobalScope(ClinicScope::class)
            ->where('appointment_id', $appointment->id)
            ->with(['patient', 'doctor', 'appointment', 'medicationRecords', 'clinic'])
            ->firstOrFail();

        return $this->success(new ConsultationResource($consultation));
    }

    /**
     * GET /api/patient/consultations/{id}/print
     * Return prescription print data for one of the patient's consultations.
     */
    public function printData(int $id, Request $request): JsonResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return $this->error('Patient profile not found.', 404);
        }

        $consultation = Consultation::withoutGlobalScope(ClinicScope::class)
            ->where('id', $id)
            ->where('patient_id', $patient->id)
            ->with(['patient', 'doctor', 'appointment', 'medicationRecords', 'clinic'])
            ->firstOrFail();

        return $this->success(PrescriptionPresenter::make($consultation)->toPrintArray());
    }

    /**
     * POST /api/patient/appointments/{id}/reschedule
     * Reschedule one of the patient's pending/confirmed appointments.
     */
    public function reschedule(int $id, Request $request, AppointmentService $service): JsonResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return $this->error('Patient profile not found.', 404);
        }

        $validated = $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i',
        ]);

        $appointment = Appointment::withoutGlobalScope(ClinicScope::class)
            ->where('id', $id)
            ->where('patient_id', $patient->id)
            ->firstOrFail();

        if (! $appointment->isCancellable()) {
            return $this->error('This appointment cannot be rescheduled.', 422);
        }

        if (! $service->isSlotAvailable($appointment->doctor_id, $validated['date'], $validated['time'], $id)) {
            return $this->error('The selected time slot is not available.', 422);
        }

        $appointment->update([
            'appointment_date' => $validated['date'],
            'start_time' => $validated['time'],
            'status' => Appointment::STATUS_PENDING,
        ]);

        return $this->success(
            new AppointmentResource($appointment->fresh(['patient', 'doctor', 'clinic'])),
            'Appointment rescheduled successfully.'
        );
    }
}
