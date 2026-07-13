<?php

namespace App\Http\Controllers\Web\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Clinic\Concerns\ResolvesClinic;
use App\Models\core\Appointment;
use App\Models\core\ClinicNotification;
use App\Models\core\Doctor;
use App\Models\core\DoctorService;
use App\Models\core\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    use ResolvesClinic;

    public function index(Request $request): View
    {
        $clinicId = $this->resolveClinic()->id;
        $doctorId = auth()->user()?->doctor?->id;

        $query = Appointment::with(['patient:id,full_name,phone', 'doctor:id,name', 'consultation:id,appointment_id'])
            ->select(['id', 'patient_id', 'doctor_id', 'clinic_id', 'appointment_date', 'start_time', 'status', 'source', 'is_paid', 'total_price', 'queue_number', 'type', 'created_at'])
            ->where('clinic_id', $clinicId)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId));

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->date);
        }

        if ($request->filled('month') && $request->filled('year')) {
            $query->whereMonth('appointment_date', $request->month)
                ->whereYear('appointment_date', $request->year);
        } elseif ($request->filled('month')) {
            $query->whereMonth('appointment_date', $request->month);
        } elseif ($request->filled('year')) {
            $query->whereYear('appointment_date', $request->year);
        }

        $appointments = $query->latest()->paginate(15);

        return view('clinic.appointments.index', compact('appointments'));
    }

    public function create(): View
    {
        $clinicId = $this->resolveClinic()->id;
        $doctorId = auth()->user()?->doctor?->id;

        // Patients scoped to this doctor's own patients
        $patients = Patient::where('clinic_id', $clinicId)
            ->when($doctorId, fn ($q) => $q->whereHas('appointments', fn ($a) => $a->where('doctor_id', $doctorId)))
            ->get();

        // Only the logged-in doctor (no cross-doctor assignment)
        $doctors = Doctor::whereHas('clinics', fn ($q) => $q->where('clinics.id', $clinicId))
            ->when($doctorId, fn ($q) => $q->where('id', $doctorId))
            ->get();

        $doctorServices = DoctorService::where('clinic_id', $clinicId)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->get();

        return view('clinic.appointments.create', compact('patients', 'doctors', 'doctorServices'));
    }

    public function store(Request $request)
    {
        $clinic = $this->resolveClinic();
        $clinicId = $clinic->id;
        $doctorId = auth()->user()?->doctor?->id;

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'source' => 'required|in:clinic,online',
            'type' => 'required|in:consultation,followup',
            'is_paid' => 'boolean',
            'notes' => 'nullable|string',
            'services' => 'nullable|array',
            'services.*' => 'exists:doctor_services,id',
        ]);

        // Always assign the logged-in doctor
        $validated['doctor_id'] = $doctorId;

        // Ownership check: patient must belong to this clinic
        abort_unless(
            Patient::where('id', $validated['patient_id'])->where('clinic_id', $clinicId)->exists(),
            403,
            'Patient does not belong to this clinic.'
        );

        $doctor = Doctor::findOrFail($validated['doctor_id']);

        $basePrice = $validated['type'] === 'followup' ? ($doctor->followup_price ?? 0) : ($doctor->price ?? 0);
        $servicesTotal = 0;

        if (! empty($validated['services'])) {
            $servicesTotal = DoctorService::whereIn('id', $validated['services'])->sum('price');
        }

        $validated['total_price'] = $basePrice + $servicesTotal;
        $validated['end_time'] = Carbon::parse($validated['start_time'])->addMinutes(30)->format('H:i');
        $validated['clinic_id'] = $clinicId;
        $validated['status'] = Appointment::STATUS_CONFIRMED;
        $validated['is_paid'] = $request->has('is_paid');

        $lastQueue = Appointment::where('clinic_id', $clinicId)
            ->whereDate('appointment_date', $validated['appointment_date'])
            ->max('queue_number');

        $validated['queue_number'] = $lastQueue ? $lastQueue + 1 : 1;

        $appointment = Appointment::create(Arr::except($validated, ['services']));

        if (! empty($validated['services'])) {
            $prices = DoctorService::whereIn('id', $validated['services'])->pluck('price', 'id');
            $servicesData = $prices->mapWithKeys(fn ($price, $id) => [$id => ['price' => $price]])->all();
            $appointment->services()->sync($servicesData);
        }

        // Notify the assigned doctor only
        $patient = Patient::find($validated['patient_id']);
        ClinicNotification::notify(
            clinicId: $clinicId,
            title: __('New Appointment Booked'),
            message: __(':patient has a new appointment with Dr. :doctor on :date', [
                'patient' => $patient?->full_name ?? 'Unknown',
                'doctor' => $doctor->name,
                'date' => Carbon::parse($validated['appointment_date'])->format('d M Y'),
            ]),
            type: ClinicNotification::TYPE_APPOINTMENT,
            data: ['appointment_id' => $appointment->id],
            userId: $doctor->user_id,
        );

        return redirect()->route('clinic.appointments.index')->with('success', 'Appointment booked successfully.');
    }

    public function confirm(Appointment $appointment)
    {
        $clinicId = $this->resolveClinic()->id;
        $doctorId = auth()->user()?->doctor?->id;
        abort_if($appointment->clinic_id !== $clinicId, 403);
        abort_if($doctorId && $appointment->doctor_id !== $doctorId, 403);

        if ($appointment->status === Appointment::STATUS_PENDING) {
            $updates = ['status' => Appointment::STATUS_CONFIRMED];

            if (is_null($appointment->queue_number)) {
                $lastQueue = Appointment::where('clinic_id', $clinicId)
                    ->whereDate('appointment_date', $appointment->appointment_date)
                    ->max('queue_number');

                $updates['queue_number'] = $lastQueue ? $lastQueue + 1 : 1;
            }

            $appointment->update($updates);

            // Auto-link patient to user account if user exists
            $patient = $appointment->patient;
            if ($patient && is_null($patient->user_id)) {
                $userQuery = User::query();
                $hasQuery = false;

                if ($patient->phone) {
                    $userQuery->where('phone', $patient->phone);
                    $hasQuery = true;
                }
                if ($patient->email) {
                    if ($hasQuery) {
                        $userQuery->orWhere('email', $patient->email);
                    } else {
                        $userQuery->where('email', $patient->email);
                        $hasQuery = true;
                    }
                }

                if ($hasQuery) {
                    $user = $userQuery->first();
                    if ($user) {
                        $patient->update(['user_id' => $user->id]);
                    }
                }
            }

            return back()->with('success', 'Appointment confirmed and added to queue.');
        }

        return back()->with('error', 'Appointment cannot be confirmed.');
    }

    public function markPaid(Appointment $appointment)
    {
        $clinicId = $this->resolveClinic()->id;
        $doctorId = auth()->user()?->doctor?->id;
        abort_if($appointment->clinic_id !== $clinicId, 403);
        abort_if($doctorId && $appointment->doctor_id !== $doctorId, 403);

        // Auto-calculate the amount from the booking type (consultation / follow-up)
        // plus any added services — no manual entry needed.
        $totalPrice = $this->resolveAppointmentPrice($appointment);

        $appointment->update(['is_paid' => true, 'total_price' => $totalPrice]);

        // Notify the assigned doctor about payment
        ClinicNotification::notify(
            clinicId: $clinicId,
            title: __('Payment Received'),
            message: __('Appointment #:id marked as paid. Amount: :amount', [
                'id' => $appointment->id,
                'amount' => number_format($totalPrice, 2),
            ]),
            type: ClinicNotification::TYPE_PAYMENT,
            data: ['appointment_id' => $appointment->id],
            userId: $appointment->doctor?->user_id,
        );

        return back()->with('success', 'Appointment marked as paid.');
    }

    /**
     * Resolve an appointment's price from the doctor's current fee for the booking
     * type (consultation / follow-up) plus any added services. Falls back to the
     * amount captured at booking time when the doctor's fees aren't configured.
     */
    private function resolveAppointmentPrice(Appointment $appointment): float
    {
        $servicesPrice = (float) $appointment->services()->sum('appointment_service.price');

        $basePrice = 0.0;
        if ($appointment->doctor) {
            $basePrice = (float) ($appointment->type === 'followup'
                ? ($appointment->doctor->followup_price ?? 0)
                : ($appointment->doctor->price ?? 0));
        }

        $computed = $basePrice + $servicesPrice;

        return $computed > 0 ? $computed : (float) $appointment->total_price;
    }
}
