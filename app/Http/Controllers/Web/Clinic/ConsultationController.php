<?php

namespace App\Http\Controllers\Web\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Clinic\Concerns\ResolvesClinic;
use App\Models\core\Appointment;
use App\Models\core\Consultation;
use App\Models\core\ConsultationMedication;
use App\Models\core\Diagnosis;
use App\Models\core\FavoriteInvestigation;
use App\Models\core\Investigation;
use App\Models\core\PrescriptionTemplate;
use App\Models\core\SuggestionRule;
use App\Models\core\Symptom;
use App\Services\PatientHistoryService;
use App\Support\PrescriptionPresenter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    use ResolvesClinic;

    public function __construct(
        protected PatientHistoryService $historyService
    ) {}

    public function create(Appointment $appointment): View
    {
        $clinic = $this->resolveClinic();
        abort_if($appointment->clinic_id !== $clinic->id, 403);

        $patient = $appointment->patient;
        abort_if(is_null($patient), 404, 'Patient not found for this appointment.');

        $diagnoses = Diagnosis::where('clinic_id', $clinic->id)->orderBy('name')->get();
        $symptoms = Symptom::where('clinic_id', $clinic->id)->orderBy('name')->get();

        $previousHistories = $this->historyService->recentForPatient($patient->id);

        // Diagnoses previously recorded for THIS patient (one-click quick pick)
        $patientDiagnoses = $this->previousDiagnosesFor($patient->id);

        // Fetch active doctor's template schema
        $doctorId = auth()->user()->doctor?->id;
        $template = PrescriptionTemplate::where('doctor_id', $doctorId)
            ->whereNotNull('schema')
            ->first();

        $prescriptionSchema = $this->withHistoryStep($template ? $template->schema : [
            ['id' => 'symptoms', 'title' => 'History & Symptoms', 'enabled' => true, 'custom' => false],
            ['id' => 'vitals', 'title' => 'Vital Signs', 'enabled' => true, 'custom' => false],
            ['id' => 'diagnosis', 'title' => 'Diagnosis', 'enabled' => true, 'custom' => false],
            ['id' => 'investigations', 'title' => 'Investigations', 'enabled' => true, 'custom' => false],
            ['id' => 'medications', 'title' => 'Medications', 'enabled' => true, 'custom' => false],
            ['id' => 'notes', 'title' => 'Notes', 'enabled' => true, 'custom' => false],
        ]);

        // Also fetch investigations grouped by category
        $investigations = Investigation::orderBy('category')->orderBy('name')->get()->groupBy('category');

        // Favorite investigations
        $favoriteInvestigations = FavoriteInvestigation::where('doctor_id', $doctorId)->pluck('name')->toArray();

        // Suggestion rules
        $suggestionRules = SuggestionRule::where('doctor_id', $doctorId)->get();

        $diagnosticTemplate = auth()->user()->doctor->diagnostic_template ?? [];

        return view('clinic.consultations.create', compact(
            'appointment', 'patient', 'diagnoses', 'symptoms', 'clinic', 'previousHistories',
            'patientDiagnoses', 'prescriptionSchema', 'investigations', 'favoriteInvestigations',
            'suggestionRules', 'diagnosticTemplate'
        ));
    }

    public function store(Request $request, Appointment $appointment)
    {
        $clinicId = $this->resolveClinic()->id;
        abort_if($appointment->clinic_id !== $clinicId, 403); // @phpstan-ignore-line

        $validated = $request->validate([
            'symptoms' => 'nullable|array',
            'symptoms.*' => 'required|string|min:1|max:5000',
            'diagnosis' => 'required|string',
            'treatment' => 'nullable|string',
            'notes' => 'nullable|string',
            'bp' => 'nullable|string|max:20',
            'temp' => 'nullable|string|max:10',
            'pulse' => 'nullable|string|max:10',
            'hr' => 'nullable|string|max:10',
            'rr' => 'nullable|string|max:10',
            'spo2' => 'nullable|string|max:10',
            'weight' => 'nullable|string|max:10',
            'height' => 'nullable|string|max:10',
            'medications' => 'nullable|array',
            'medications.*.medication_id' => 'nullable|integer|exists:medications,id',
            'medications.*.name' => 'nullable|string|max:255',
            'medications.*.dosage' => 'nullable|string|max:100',
            'medications.*.generic' => 'nullable|string|max:255',
            'medications.*.frequency' => 'nullable|string|max:100',
            'medications.*.route' => 'nullable|string|max:100',
            'medications.*.duration' => 'nullable|string|max:100',
            'medications.*.instructions' => 'nullable|string',
            'histories' => 'nullable|array',
            'histories.*' => 'required|string|min:2|max:5000',
            'dynamic_data' => 'nullable|array',
            'selected_investigations' => 'nullable|array',
            'next_visit' => 'nullable|date',
            'next_visit_note' => 'nullable|string|max:500',
            'diagnostic_answers' => 'nullable|array',
            'diagnostic_answers.*' => 'nullable|string|max:1000',
        ]);

        // Merge selected investigations into dynamic_data
        $dynamicData = $validated['dynamic_data'] ?? [];
        if (isset($validated['selected_investigations'])) {
            $dynamicData['investigations'] = $validated['selected_investigations'];
        }

        $consultation = Consultation::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'doctor_id' => $appointment->doctor_id,
            'clinic_id' => $appointment->clinic_id,
            'symptoms' => is_array($validated['symptoms'] ?? null) ? implode(', ', $validated['symptoms']) : ($validated['symptoms'] ?? null),
            'diagnosis' => $this->capitalizeDiagnosis($validated['diagnosis']),
            'treatment' => $validated['treatment'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'bp' => $validated['bp'] ?? null,
            'temp' => $validated['temp'] ?? null,
            'pulse' => $validated['pulse'] ?? null,
            'hr' => $validated['hr'] ?? null,
            'rr' => $validated['rr'] ?? null,
            'spo2' => $validated['spo2'] ?? null,
            'weight' => $validated['weight'] ?? null,
            'height' => $validated['height'] ?? null,
            'dynamic_data' => $dynamicData,
            'next_visit' => $validated['next_visit'] ?? null,
            'next_visit_note' => $validated['next_visit_note'] ?? null,
        ]);

        foreach (($validated['medications'] ?? []) as $idx => $med) {
            if (empty($med['name'])) {
                continue;
            }

            $medId = isset($med['medication_id']) && $med['medication_id']
                ? (int) $med['medication_id']
                : null;

            ConsultationMedication::create([
                'consultation_id' => $consultation->id,
                'medication_id' => $medId,
                'name' => $med['name'],
                'generic' => $med['generic'] ?? null,
                'dosage' => $med['dosage'] ?? null,
                'frequency' => $med['frequency'] ?? null,
                'route' => $med['route'] ?? null,
                'duration' => $med['duration'] ?? null,
                'instructions' => $med['instructions'] ?? null,
                'sort_order' => $idx,
            ]);
        }

        $historyPayload = collect($validated['histories'] ?? [])
            ->map(fn (string $text) => ['history_text' => $text])
            ->all();

        if (!empty($validated['diagnostic_answers'])) {
            foreach ($validated['diagnostic_answers'] as $question => $answer) {
                if (!empty($answer)) {
                    $historyPayload[] = [
                        'history_text' => "س: {$question}\nج: {$answer}"
                    ];
                }
            }
        }

        if ($historyPayload !== []) {
            $this->historyService->bulkStoreForVisit(
                $appointment,
                (int) $appointment->doctor_id,
                $historyPayload
            );
        }

        $appointment->update(['status' => Appointment::STATUS_COMPLETED]);

        return redirect()->route('clinic.consultations.show', $consultation->id)
            ->with('success', 'Consultation saved successfully.');
    }

    public function edit(Consultation $consultation): View
    {
        $clinic = $this->resolveClinic();
        abort_if($consultation->clinic_id !== $clinic->id, 403);

        $consultation->load(['patient', 'appointment', 'medicationRecords']);
        $appointment = $consultation->appointment;
        $patient = $consultation->patient;

        $diagnoses = Diagnosis::where('clinic_id', $clinic->id)->orderBy('name')->get();
        $symptoms = Symptom::where('clinic_id', $clinic->id)->orderBy('name')->get();

        $previousHistories = $this->historyService->recentForPatient($patient->id);
        $patientDiagnoses = $this->previousDiagnosesFor($patient->id);

        $doctorId = $consultation->doctor_id;
        $template = PrescriptionTemplate::where('doctor_id', $doctorId)
            ->whereNotNull('schema')
            ->first();

        $prescriptionSchema = $this->withHistoryStep($template ? $template->schema : [
            ['id' => 'symptoms', 'title' => 'History & Symptoms', 'enabled' => true, 'custom' => false],
            ['id' => 'vitals', 'title' => 'Vital Signs', 'enabled' => true, 'custom' => false],
            ['id' => 'diagnosis', 'title' => 'Diagnosis', 'enabled' => true, 'custom' => false],
            ['id' => 'investigations', 'title' => 'Investigations', 'enabled' => true, 'custom' => false],
            ['id' => 'medications', 'title' => 'Medications', 'enabled' => true, 'custom' => false],
            ['id' => 'notes', 'title' => 'Notes', 'enabled' => true, 'custom' => false],
        ]);

        $investigations = Investigation::orderBy('category')->orderBy('name')->get()->groupBy('category');
        $favoriteInvestigations = FavoriteInvestigation::where('doctor_id', $doctorId)->pluck('name')->toArray();
        $suggestionRules = SuggestionRule::where('doctor_id', $doctorId)->get();
        $diagnosticTemplate = auth()->user()->doctor->diagnostic_template ?? [];

        return view('clinic.consultations.edit', compact(
            'consultation', 'appointment', 'patient', 'diagnoses', 'symptoms', 'clinic', 'previousHistories',
            'patientDiagnoses', 'prescriptionSchema', 'investigations', 'favoriteInvestigations',
            'suggestionRules', 'diagnosticTemplate'
        ));
    }

    public function update(Request $request, Consultation $consultation)
    {
        $clinicId = $this->resolveClinic()->id;
        abort_if($consultation->clinic_id !== $clinicId, 403);

        $validated = $request->validate([
            'symptoms' => 'nullable|array',
            'symptoms.*' => 'required|string|min:1|max:5000',
            'diagnosis' => 'required|string',
            'treatment' => 'nullable|string',
            'notes' => 'nullable|string',
            'bp' => 'nullable|string|max:20',
            'temp' => 'nullable|string|max:10',
            'pulse' => 'nullable|string|max:10',
            'hr' => 'nullable|string|max:10',
            'rr' => 'nullable|string|max:10',
            'spo2' => 'nullable|string|max:10',
            'weight' => 'nullable|string|max:10',
            'height' => 'nullable|string|max:10',
            'medications' => 'nullable|array',
            'medications.*.medication_id' => 'nullable|integer|exists:medications,id',
            'medications.*.name' => 'nullable|string|max:255',
            'medications.*.dosage' => 'nullable|string|max:100',
            'medications.*.generic' => 'nullable|string|max:255',
            'medications.*.frequency' => 'nullable|string|max:100',
            'medications.*.route' => 'nullable|string|max:100',
            'medications.*.duration' => 'nullable|string|max:100',
            'medications.*.instructions' => 'nullable|string',
            'dynamic_data' => 'nullable|array',
            'selected_investigations' => 'nullable|array',
            'next_visit' => 'nullable|date',
            'next_visit_note' => 'nullable|string|max:500',
        ]);

        $dynamicData = $validated['dynamic_data'] ?? [];
        if (isset($validated['selected_investigations'])) {
            $dynamicData['investigations'] = $validated['selected_investigations'];
        }

        $consultation->update([
            'symptoms' => is_array($validated['symptoms'] ?? null) ? implode(', ', $validated['symptoms']) : ($validated['symptoms'] ?? null),
            'diagnosis' => $this->capitalizeDiagnosis($validated['diagnosis']),
            'treatment' => $validated['treatment'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'bp' => $validated['bp'] ?? null,
            'temp' => $validated['temp'] ?? null,
            'pulse' => $validated['pulse'] ?? null,
            'hr' => $validated['hr'] ?? null,
            'rr' => $validated['rr'] ?? null,
            'spo2' => $validated['spo2'] ?? null,
            'weight' => $validated['weight'] ?? null,
            'height' => $validated['height'] ?? null,
            'dynamic_data' => $dynamicData,
            'next_visit' => $validated['next_visit'] ?? null,
            'next_visit_note' => $validated['next_visit_note'] ?? null,
        ]);

        $consultation->medicationRecords()->delete();

        foreach (($validated['medications'] ?? []) as $idx => $med) {
            if (empty($med['name'])) {
                continue;
            }

            $medId = isset($med['medication_id']) && $med['medication_id']
                ? (int) $med['medication_id']
                : null;

            ConsultationMedication::create([
                'consultation_id' => $consultation->id,
                'medication_id' => $medId,
                'name' => $med['name'],
                'generic' => $med['generic'] ?? null,
                'dosage' => $med['dosage'] ?? null,
                'frequency' => $med['frequency'] ?? null,
                'route' => $med['route'] ?? null,
                'duration' => $med['duration'] ?? null,
                'instructions' => $med['instructions'] ?? null,
                'sort_order' => $idx,
            ]);
        }

        return redirect()->route('clinic.consultations.show', $consultation->id)
            ->with('success', 'Consultation updated successfully.');
    }

    public function show(Consultation $consultation): View
    {
        $clinic = $this->resolveClinic();
        abort_if($consultation->clinic_id !== $clinic->id, 403);

        $doctorId = $consultation->doctor_id;
        $template = PrescriptionTemplate::where('doctor_id', $doctorId)
            ->whereNotNull('schema')
            ->first();

        $prescriptionSchema = $template ? $template->schema : [
            ['id' => 'patient_info', 'title' => 'Patient Info', 'enabled' => true, 'custom' => false],
            ['id' => 'symptoms', 'title' => 'History & Symptoms', 'enabled' => true, 'custom' => false],
            ['id' => 'vitals', 'title' => 'Vital Signs', 'enabled' => true, 'custom' => false],
            ['id' => 'diagnosis', 'title' => 'Diagnosis', 'enabled' => true, 'custom' => false],
            ['id' => 'investigations', 'title' => 'Investigations', 'enabled' => true, 'custom' => false],
            ['id' => 'medications', 'title' => 'Medications', 'enabled' => true, 'custom' => false],
            ['id' => 'notes', 'title' => 'Notes', 'enabled' => true, 'custom' => false],
        ];

        return view('clinic.consultations.show', compact('consultation', 'clinic', 'prescriptionSchema'));
    }

    public function printView(Consultation $consultation): View
    {
        $clinic = $this->resolveClinic();
        abort_if($consultation->clinic_id !== $clinic->id, 403);

        $consultation->load(['patient', 'doctor', 'medicationRecords', 'clinic']);
        $rx = PrescriptionPresenter::make($consultation, $clinic);

        return view('prescriptions.print', compact('consultation', 'rx', 'clinic'));
    }

    public function storeDiagnosis(Request $request)
    {
        $clinicId = $this->resolveClinic()->id;

        $request->validate(['name' => 'required|string|max:255']);

        $diagnosis = Diagnosis::firstOrCreate(
            ['clinic_id' => $clinicId, 'name' => $this->capitalizeDiagnosis(trim($request->name))]
        );

        return response()->json(['id' => $diagnosis->id, 'name' => $diagnosis->name]);
    }

    /**
     * Capitalize the first letter of every word — Latin letters only, so
     * Arabic text and already-uppercased tokens (e.g. "DM", "COPD") are left intact.
     */
    private function capitalizeDiagnosis(string $value): string
    {
        return preg_replace_callback(
            '/(^|\s)([a-z])/',
            fn (array $m): string => $m[1].strtoupper($m[2]),
            $value
        );
    }

    /**
     * Guarantee the "Patient Medical History" step exists and appears first,
     * regardless of the doctor's saved prescription template.
     *
     * @param  array<int, array<string, mixed>>  $schema
     * @return array<int, array<string, mixed>>
     */
    private function withHistoryStep(array $schema): array
    {
        foreach ($schema as $block) {
            if (($block['id'] ?? null) === 'history') {
                return $schema; // Respect an explicitly-positioned history step.
            }
        }

        array_unshift($schema, [
            'id' => 'history',
            'title' => 'Patient Medical History',
            'enabled' => true,
            'custom' => false,
        ]);

        return $schema;
    }

    /**
     * Distinct diagnoses previously recorded for a patient, newest first.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function previousDiagnosesFor(int $patientId): \Illuminate\Support\Collection
    {
        return Consultation::where('patient_id', $patientId)
            ->whereNotNull('diagnosis')
            ->orderByDesc('created_at')
            ->limit(50)
            ->pluck('diagnosis')
            ->flatMap(fn ($value) => preg_split('/\s*;\s*/', (string) $value))
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->take(12)
            ->values();
    }

    public function storeSymptom(Request $request)
    {
        $clinicId = $this->resolveClinic()->id;

        $request->validate(['name' => 'required|string|max:255']);

        $symptom = Symptom::firstOrCreate(
            ['clinic_id' => $clinicId, 'name' => trim($request->name)]
        );

        return response()->json(['id' => $symptom->id, 'name' => $symptom->name]);
    }
}
