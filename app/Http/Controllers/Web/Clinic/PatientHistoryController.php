<?php

namespace App\Http\Controllers\Web\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Clinic\Concerns\ResolvesClinic;
use App\Models\core\Patient;
use App\Services\PatientHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientHistoryController extends Controller
{
    use ResolvesClinic;

    public function __construct(
        protected PatientHistoryService $service
    ) {}

    public function suggestions(Request $request): JsonResponse
    {
        $clinic = $this->resolveClinic();

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
        ]);

        $patient = Patient::where('clinic_id', $clinic->id)->findOrFail($validated['patient_id']);

        abort_if(
            auth()->user()?->doctor
            && ! $patient->appointments()->where('doctor_id', auth()->user()->doctor->id)->exists(),
            403
        );

        $suggestions = $this->service->suggestions(
            $validated['q'],
            $patient->id,
            $clinic->id
        );

        return response()->json(['suggestions' => $suggestions]);
    }
}
