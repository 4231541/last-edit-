<?php

namespace App\Http\Controllers\Web\Patient;

use App\Http\Controllers\Controller;
use App\Models\core\Appointment;
use App\Models\core\Clinic;
use App\Models\core\ClinicNotification;
use App\Models\core\Consultation;
use App\Models\core\DoctorReview;
use App\Models\core\Patient;
use App\Models\Scopes\ClinicScope;
use App\Services\AppointmentService;
use App\Support\PrescriptionPresenter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    // ── Helpers ───────────────────────────────────────────────────────────────

    private function patient()
    {
        $user = auth()->user();

        // Find matching patient by user_id, email, or phone
        $patient = Patient::withoutGlobalScopes()
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id);
                if ($user->email) {
                    $query->orWhere('email', $user->email);
                }
                if ($user->phone) {
                    $query->orWhere('phone', $user->phone);
                }
            })
            ->first();

        // Auto-link if found but not linked
        if ($patient && empty($patient->user_id)) {
            $patient->update(['user_id' => $user->id]);
        }

        return $patient;
    }

    private function patientIds()
    {
        $user = auth()->user();

        $patients = Patient::withoutGlobalScopes()
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id);
                if ($user->email) {
                    $query->orWhere('email', $user->email);
                }
                if ($user->phone) {
                    $query->orWhere('phone', $user->phone);
                }
            })
            ->get();

        // Auto-link any unlinked matching patients
        foreach ($patients as $p) {
            if (empty($p->user_id)) {
                $p->update(['user_id' => $user->id]);
            }
        }

        return $patients->pluck('id')->toArray();
    }

    private function appointmentQuery()
    {
        $ids = $this->patientIds();

        return Appointment::withoutGlobalScope(ClinicScope::class)
            ->whereIn('patient_id', ! empty($ids) ? $ids : [0]);
    }

    private function consultationQuery()
    {
        $ids = $this->patientIds();

        return Consultation::withoutGlobalScope(ClinicScope::class)
            ->whereIn('patient_id', ! empty($ids) ? $ids : [0]);
    }

    private function notificationQuery()
    {
        return ClinicNotification::withoutGlobalScope(ClinicScope::class)
            ->where('user_id', auth()->id());
    }

    // ── Dashboard ─────────────────────────────────────────────────────────────

    public function dashboard()
    {
        $patient = $this->patient();

        $stats = [
            'total_appointments' => $patient ? $this->appointmentQuery()->count() : 0,
            'upcoming_appointments' => $patient ? $this->appointmentQuery()
                ->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])
                ->where('appointment_date', '>=', today())
                ->count() : 0,
            'total_consultations' => $patient ? $this->consultationQuery()->count() : 0,
            'unread_notifications' => $this->notificationQuery()->where('is_read', false)->count(),
        ];

        $upcomingAppointments = $patient
            ? $this->appointmentQuery()
                ->with(['doctor', 'clinic'])
                ->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])
                ->where('appointment_date', '>=', today())
                ->orderBy('appointment_date')
                ->orderBy('start_time')
                ->limit(5)
                ->get()
            : collect();

        $recentConsultations = $patient
            ? $this->consultationQuery()
                ->with(['doctor', 'appointment'])
                ->latest()
                ->limit(3)
                ->get()
            : collect();

        return view('patient.dashboard', compact('patient', 'stats', 'upcomingAppointments', 'recentConsultations'));
    }

    public function queueStatus()
    {
        $patient = $this->patient();
        if (! $patient) {
            return response()->json(['status' => 'no_patient']);
        }

        // Find an appointment for today that is pending or confirmed
        $todayAppointment = $this->appointmentQuery()
            ->with(['doctor', 'clinic'])
            ->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])
            ->where('appointment_date', today()->toDateString())
            ->orderBy('start_time')
            ->first();

        if (! $todayAppointment) {
            return response()->json(['status' => 'no_appointment_today']);
        }

        // Calculate patients ahead
        $patientsAhead = Appointment::withoutGlobalScopes()
            ->where('doctor_id', $todayAppointment->doctor_id)
            ->where('appointment_date', today()->toDateString())
            ->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])
            ->where(function ($query) use ($todayAppointment) {
                // Same doctor, same day: earlier start_time OR (same start_time but smaller ID)
                $query->where('start_time', '<', $todayAppointment->start_time)
                      ->orWhere(function ($q) use ($todayAppointment) {
                          $q->where('start_time', '=', $todayAppointment->start_time)
                            ->where('id', '<', $todayAppointment->id);
                      });
            })
            ->count();

        return response()->json([
            'status' => 'success',
            'appointment_id' => $todayAppointment->id,
            'doctor_name' => $todayAppointment->doctor->display_name,
            'patients_ahead' => $patientsAhead,
            'start_time' => \Carbon\Carbon::parse($todayAppointment->start_time)->format('h:i A'),
        ]);
    }

    // ── Profile ───────────────────────────────────────────────────────────────

    public function profile()
    {
        $user = auth()->user();
        $patient = $this->patient();

        return view('patient.profile', compact('user', 'patient'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'blood_type' => 'nullable|string|max:10',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'chronic_diseases' => 'nullable|string|max:1000',
            'allergies' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
        ]);

        $userFields = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['phone'])) {
            $userFields['phone'] = $validated['phone'];
        }

        $user->update($userFields);

        $patientFields = [
            'full_name' => $validated['name'],
            'english_name' => $validated['name'],
            'email' => $validated['email'],
            'blood_type' => $validated['blood_type'] ?? null,
            'birth_date' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'chronic_diseases' => $validated['chronic_diseases'] ?? null,
            'allergies' => $validated['allergies'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ];

        // Ensure any existing unlinked patients that match email/phone are linked
        $patients = Patient::withoutGlobalScopes()
            ->where(function ($query) use ($user, $validated) {
                $query->where('user_id', $user->id);
                if (! empty($validated['email'])) {
                    $query->orWhere('email', $validated['email']);
                }
                if (! empty($validated['phone'])) {
                    $query->orWhere('phone', $validated['phone']);
                }
            })
            ->get();

        if ($patients->isNotEmpty()) {
            foreach ($patients as $p) {
                $p->update(array_merge($patientFields, ['user_id' => $user->id]));
            }
        } else {
            // Create a default patient profile
            $patientFields['user_id'] = $user->id;
            $patientFields['clinic_id'] = Clinic::first()?->id ?? 1;
            Patient::create($patientFields);
        }

        return redirect()->route('patient.profile')
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث الملف الشخصي بنجاح.' : 'Profile updated successfully.');
    }

    // ── Appointments ──────────────────────────────────────────────────────────

    public function appointments(Request $request)
    {
        $patient = $this->patient();

        $query = $this->appointmentQuery()->with(['doctor', 'clinic', 'consultation']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $appointments = $query
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->paginate(10)
            ->appends($request->only('status'));

        return view('patient.appointments.index', compact('appointments'));
    }

    // ── Reschedule ────────────────────────────────────────────────────────────

    public function rescheduleForm(int $id)
    {
        $appointment = $this->appointmentQuery()
            ->with(['doctor', 'clinic'])
            ->findOrFail($id);

        abort_unless($appointment->isCancellable(), 422, 'This appointment cannot be rescheduled.');

        return view('patient.appointments.reschedule', compact('appointment'));
    }

    public function reschedule(int $id, Request $request, AppointmentService $service)
    {
        $appointment = $this->appointmentQuery()->findOrFail($id);

        abort_unless($appointment->isCancellable(), 422, 'This appointment cannot be rescheduled.');

        $validated = $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i',
        ]);

        if (! $service->isSlotAvailable($appointment->doctor_id, $validated['date'], $validated['time'], $id)) {
            return back()->withErrors(['time' => app()->getLocale() === 'ar'
                ? 'هذا الموعد غير متاح. يرجى اختيار وقت آخر.'
                : 'This time slot is not available. Please choose another.']);
        }

        $appointment->update([
            'appointment_date' => $validated['date'],
            'start_time' => $validated['time'],
            'status' => Appointment::STATUS_PENDING,
        ]);

        return redirect()->route('patient.appointments')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم تغيير موعدك بنجاح.'
                : 'Appointment rescheduled successfully.');
    }

    // ── Consultations (Medical History) ───────────────────────────────────────

    public function consultations()
    {
        $consultations = $this->consultationQuery()
            ->with(['doctor', 'appointment', 'medicationRecords'])
            ->latest()
            ->paginate(10);

        return view('patient.consultations.index', compact('consultations'));
    }

    public function showConsultation(int $id)
    {
        $consultation = $this->consultationQuery()
            ->where('id', $id)
            ->with(['doctor', 'appointment', 'medicationRecords', 'clinic'])
            ->firstOrFail();

        $patient = $this->patient();
        $review = $patient
            ? DoctorReview::where('consultation_id', $id)
                ->where('patient_id', $patient->id)
                ->first()
            : null;

        $rx = \App\Support\PrescriptionPresenter::make($consultation, $consultation->clinic);

        return view('patient.consultations.show', compact('consultation', 'review', 'rx'));
    }

    public function storeReview(int $id, Request $request)
    {
        $patient = $this->patient();
        abort_if(! $patient, 403, 'No patient profile linked to this account.');

        $consultation = $this->consultationQuery()
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        DoctorReview::updateOrCreate(
            ['consultation_id' => $consultation->id, 'patient_id' => $patient->id],
            [
                'doctor_id' => $consultation->doctor_id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        return redirect()->route('patient.consultations.show', $id)
            ->with('success', app()->getLocale() === 'ar'
                ? 'شكراً! تم حفظ تقييمك بنجاح.'
                : 'Thank you! Your review has been saved.');
    }

    public function printPrescription(int $id)
    {
        $consultation = $this->consultationQuery()
            ->where('id', $id)
            ->with(['doctor', 'appointment', 'medicationRecords', 'clinic', 'patient'])
            ->firstOrFail();

        $rx = PrescriptionPresenter::make($consultation);

        return view('prescriptions.print', compact('consultation', 'rx'));
    }

    // ── Notifications ─────────────────────────────────────────────────────────

    public function notifications()
    {
        $notifications = $this->notificationQuery()
            ->latest()
            ->paginate(20);

        $unreadCount = $this->notificationQuery()->where('is_read', false)->count();

        return view('patient.notifications.index', compact('notifications', 'unreadCount'));
    }

    public function checkNotifications()
    {
        $notifications = $this->notificationQuery()
            ->latest()
            ->limit(5)
            ->get(['id', 'title', 'message', 'type', 'is_read', 'created_at']);

        $count = $this->notificationQuery()->where('is_read', false)->count();

        return response()->json([
            'count' => $count,
            'notifications' => $notifications->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'type' => $n->type,
                'is_read' => $n->is_read,
                'created_at' => $n->created_at?->diffForHumans(),
            ]),
        ]);
    }

    public function markNotificationRead(int $id)
    {
        $notification = $this->notificationQuery()->findOrFail($id);
        $notification->markAsRead();

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    public function markAllNotificationsRead()
    {
        $this->notificationQuery()
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم قراءة جميع الإشعارات.' : 'All notifications marked as read.');
    }
}
