<?php

namespace App\Http\Controllers\Api\v1\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStorePatientHistoriesRequest;
use App\Http\Requests\StorePatientHistoryRequest;
use App\Http\Resources\PatientHistoryCollection;
use App\Http\Resources\PatientHistoryResource;
use App\Models\core\Appointment;
use App\Models\core\Patient;
use App\Models\core\PatientHistory;
use App\Services\PatientHistoryService;
use App\Traits\HttpResponses;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PatientHistoryController extends Controller
{
    use AuthorizesRequests, HttpResponses;

    public function __construct(
        protected PatientHistoryService $service
    ) {}

    public function index(int $patientId, Request $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);

        if (! $clinicId) {
            return $this->error('Clinic could not be determined', 400);
        }

        $patient = Patient::where('clinic_id', $clinicId)->findOrFail($patientId);

        $this->authorize('view', $patient);

        $histories = $this->service->listForPatient($patient, $request->all());

        return $this->success(new PatientHistoryCollection($histories));
    }

    public function suggestions(Request $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);

        if (! $clinicId) {
            return $this->error('Clinic could not be determined', 400);
        }

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
        ]);

        $patient = Patient::where('clinic_id', $clinicId)->findOrFail($validated['patient_id']);

        $this->authorize('view', $patient);

        $suggestions = $this->service->suggestions(
            $validated['q'],
            $patient->id,
            $clinicId
        );

        return $this->success(['suggestions' => $suggestions]);
    }

    public function store(StorePatientHistoryRequest $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);

        if (! $clinicId) {
            return $this->error('Clinic could not be determined', 400);
        }

        $data = $request->validated();

        $patient = Patient::where('clinic_id', $clinicId)->findOrFail($data['patient_id']);
        $visit = Appointment::where('clinic_id', $clinicId)->findOrFail($data['visit_id']);

        abort_if($visit->patient_id !== $patient->id, 422, 'Visit does not belong to this patient.');

        Gate::authorize('create', [PatientHistory::class, $patient]);

        $history = $this->service->store($data);

        $history->load(['doctor:id,name,arabic_name', 'visit:id,appointment_date']);

        return $this->success(new PatientHistoryResource($history), 'History created successfully', 201);
    }

    public function bulkStore(int $visitId, BulkStorePatientHistoriesRequest $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);

        if (! $clinicId) {
            return $this->error('Clinic could not be determined', 400);
        }

        $visit = Appointment::where('clinic_id', $clinicId)
            ->with('patient')
            ->findOrFail($visitId);

        Gate::authorize('bulkCreate', [PatientHistory::class, $visit]);

        $doctorId = $request->user()?->doctor?->id ?? $visit->doctor_id;

        $histories = $this->service->bulkStoreForVisit(
            $visit,
            (int) $doctorId,
            $request->validated('histories')
        );

        $histories->load(['doctor:id,name,arabic_name', 'visit:id,appointment_date']);

        return $this->success(
            PatientHistoryResource::collection($histories),
            'Histories saved successfully',
            201
        );
    }

    private function resolveClinicId(Request $request): ?int
    {
        $user = $request->user();

        return $user?->clinic_id
            ?? $user?->doctor?->clinics()->value('clinics.id');
    }
}
