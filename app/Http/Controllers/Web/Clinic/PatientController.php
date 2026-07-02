<?php

namespace App\Http\Controllers\Web\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Clinic\Concerns\ResolvesClinic;
use App\Models\core\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatientController extends Controller
{
    use ResolvesClinic;

    public function index(Request $request): View
    {
        $clinic = $this->resolveClinic();
        $doctorId = auth()->user()?->doctor?->id;
        $search = $request->query('search');

        $baseQuery = Patient::query()
            ->where('clinic_id', $clinic->id);

        $patients = (clone $baseQuery)
            ->when($search, fn ($query, $search) => $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->withCount('appointments')
            ->withMax('appointments', 'appointment_date')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $counts = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status != ? OR status IS NULL THEN 1 ELSE 0 END) as inactive', ['active', 'active'])
            ->first();

        $summary = [
            'total' => (int) $counts->total,
            'active' => (int) $counts->active,
            'inactive' => (int) $counts->inactive,
        ];

        return view('clinic.patients.index', compact('patients', 'summary', 'search'));
    }

    public function create(): View
    {
        return view('clinic.patients.create');
    }

    public function store(Request $request)
    {
        $clinic = $this->resolveClinic();

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'english_name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('patients')->where(fn ($q) => $q->where('clinic_id', $clinic->id)),
            ],
            'ssn' => 'nullable|string|max:50',
            'birth_date' => 'nullable|date',
            'age' => 'nullable|integer',
            'gender' => 'required|in:male,female',
            'nationality' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'policy_name' => 'nullable|string|max:255',
            'class' => 'nullable|string|max:50',
            'card_no' => 'nullable|string|max:100',
        ]);

        // Auto-calculate age or birth date
        if (! empty($validated['birth_date']) && empty($validated['age'])) {
            $validated['age'] = Carbon::parse($validated['birth_date'])->age;
        } elseif (! empty($validated['age']) && empty($validated['birth_date'])) {
            $validated['birth_date'] = now()->subYears($validated['age'])->startOfYear()->format('Y-m-d');
        }

        $validated['clinic_id'] = $clinic->id;
        $validated['status'] = 'active';

        Patient::create($validated);

        return redirect()->route('clinic.patients.index')->with('success', 'Patient added successfully.');
    }

    /** Check the logged-in doctor has at least one appointment with this patient. */
    private function abortIfNotOwnPatient(Patient $patient, int $clinicId): void
    {
        abort_if($patient->clinic_id !== $clinicId, 403);

        $doctorId = auth()->user()?->doctor?->id;
        if ($doctorId) {
            abort_unless(
                $patient->appointments()->where('doctor_id', $doctorId)->exists(),
                403
            );
        }
    }

    public function show(Patient $patient, Request $request): View
    {
        $clinic = $this->resolveClinic();
        $this->abortIfNotOwnPatient($patient, $clinic->id);

        $doctorId = auth()->user()?->doctor?->id;
        $patient->load(['appointments' => fn ($query) => $query
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->with('doctor:id,name,arabic_name')
            ->latest('appointment_date')]);

        $histories = $patient->histories()
            ->with(['doctor:id,name,arabic_name', 'visit:id,appointment_date'])
            ->when($request->query('history_search'), fn ($q, $search) => $q->where('history_text', 'like', '%'.$search.'%'))
            ->when($request->query('history_doctor'), fn ($q, $doctorFilter) => $q->where('doctor_id', $doctorFilter))
            ->paginate(15, ['*'], 'history_page')
            ->withQueryString();

        $historyDoctors = $patient->histories()
            ->with('doctor:id,name,arabic_name')
            ->get()
            ->pluck('doctor')
            ->filter()
            ->unique('id')
            ->values();

        return view('clinic.patients.show', compact('patient', 'histories', 'historyDoctors'));
    }

    public function edit(Patient $patient): View
    {
        $clinic = $this->resolveClinic();
        $this->abortIfNotOwnPatient($patient, $clinic->id);

        return view('clinic.patients.edit', compact('patient'));
    }

    public function update(Request $request, Patient $patient)
    {
        $clinic = $this->resolveClinic();
        $this->abortIfNotOwnPatient($patient, $clinic->id);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'english_name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('patients')->where(fn ($q) => $q->where('clinic_id', $clinic->id))->ignore($patient->id),
            ],
            'ssn' => 'nullable|string|max:50',
            'birth_date' => 'nullable|date',
            'age' => 'nullable|integer',
            'gender' => 'required|in:male,female',
            'nationality' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'policy_name' => 'nullable|string|max:255',
            'class' => 'nullable|string|max:50',
            'card_no' => 'nullable|string|max:100',
            'status' => 'required|in:active,inactive',
        ]);

        // Auto-calculate age or birth date
        if (! empty($validated['birth_date']) && empty($validated['age'])) {
            $validated['age'] = Carbon::parse($validated['birth_date'])->age;
        } elseif (! empty($validated['age']) && empty($validated['birth_date'])) {
            $validated['birth_date'] = now()->subYears($validated['age'])->startOfYear()->format('Y-m-d');
        }

        $patient->update($validated);

        return redirect()->route('clinic.patients.index')->with('success', 'Patient updated successfully.');
    }

    public function destroy(Patient $patient)
    {
        $clinic = $this->resolveClinic();
        $this->abortIfNotOwnPatient($patient, $clinic->id);

        $patient->delete();

        return redirect()->route('clinic.patients.index')->with('success', 'Patient deleted successfully.');
    }
}
