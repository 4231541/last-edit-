<?php

namespace App\Http\Controllers\Web\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Clinic\Concerns\ResolvesClinic;
use App\Models\core\Appointment;
use App\Models\core\Patient;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesClinic;

    public function index(): View
    {
        $clinic = $this->resolveClinic();
        $doctorId = auth()->user()?->doctor?->id;

        $apptBase = Appointment::query()
            ->where('clinic_id', $clinic->id)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId));

        $completedCount = (clone $apptBase)
            ->whereDate('appointment_date', now())
            ->where('status', Appointment::STATUS_COMPLETED)
            ->count();

        $stats = [
            'total_patients' => Patient::query()
                ->where('clinic_id', $clinic->id)
                ->when($doctorId, fn ($q) => $q->whereHas('appointments', fn ($a) => $a->where('doctor_id', $doctorId)))
                ->count(),
            'today_appointments' => (clone $apptBase)->whereDate('appointment_date', now())->count(),
            'completed_today' => $completedCount,
            'pending_today' => (clone $apptBase)
                ->whereDate('appointment_date', now())
                ->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])
                ->count(),
            'revenue_today' => (clone $apptBase)
                ->whereDate('appointment_date', now())
                ->where('is_paid', true)
                ->sum('total_price'),
        ];

        $recentAppointments = (clone $apptBase)
            ->with(['patient:id,full_name', 'doctor:id,name'])
            ->latest('appointment_date')
            ->limit(5)
            ->get();

        return view('clinic.dashboard', compact('clinic', 'stats', 'recentAppointments'));
    }
}
