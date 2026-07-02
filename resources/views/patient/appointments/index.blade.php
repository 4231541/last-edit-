@extends('layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'مواعيدي' : 'My Appointments')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ app()->getLocale() === 'ar' ? 'مواعيدي' : 'My Appointments' }}</h1>
        <p class="page-subtitle">{{ app()->getLocale() === 'ar' ? 'عرض وإدارة جميع مواعيدك' : 'View and manage all your appointments' }}</p>
    </div>
    {{-- Status Filter --}}
    <form action="{{ route('patient.appointments') }}" method="GET">
        <select name="status" class="form-control" onchange="this.form.submit()" style="min-width: 160px;">
            <option value="">{{ app()->getLocale() === 'ar' ? 'كل الحالات' : 'All Statuses' }}</option>
            <option value="pending"   {{ request('status') === 'pending'   ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'قيد الانتظار' : 'Pending' }}</option>
            <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'مؤكد' : 'Confirmed' }}</option>
            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'مكتمل' : 'Completed' }}</option>
            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'ملغي' : 'Cancelled' }}</option>
        </select>
    </form>
</div>

<div class="card">
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ app()->getLocale() === 'ar' ? 'الطبيب' : 'Doctor' }}</th>
                    <th>{{ app()->getLocale() === 'ar' ? 'التاريخ والوقت' : 'Date & Time' }}</th>
                    <th>{{ app()->getLocale() === 'ar' ? 'العيادة' : 'Clinic' }}</th>
                    <th>{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                    <th style="text-align: end;">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $appt)
                <tr>
                    <td>
                        <div style="font-weight: 600; font-size: 13px;">{{ $appt->doctor?->display_name ?? '—' }}</div>
                        <div style="font-size: 11px; color: var(--text-muted);">{{ $appt->doctor?->specialty ?? '' }}</div>
                    </td>
                    <td dir="ltr">
                        <div style="font-weight: 600; font-size: 13px;">{{ $appt->appointment_date?->format('d M Y') ?? '—' }}</div>
                        <div style="font-size: 11px; color: var(--text-muted);">
                            {{ $appt->start_time ? \Carbon\Carbon::parse($appt->start_time)->format('h:i A') : '' }}
                        </div>
                    </td>
                    <td>
                        <div style="font-size: 13px;">{{ $appt->clinic?->name ?? '—' }}</div>
                    </td>
                    <td>
                        @if($appt->status === 'completed')
                            <span class="badge badge-success">{{ app()->getLocale() === 'ar' ? 'مكتمل' : 'Completed' }}</span>
                        @elseif($appt->status === 'cancelled')
                            <span class="badge badge-danger">{{ app()->getLocale() === 'ar' ? 'ملغي' : 'Cancelled' }}</span>
                        @elseif($appt->status === 'confirmed')
                            <span class="badge badge-primary">{{ app()->getLocale() === 'ar' ? 'مؤكد' : 'Confirmed' }}</span>
                        @else
                            <span class="badge badge-warning">{{ app()->getLocale() === 'ar' ? 'قيد الانتظار' : 'Pending' }}</span>
                        @endif
                    </td>
                    <td style="text-align: end;">
                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                            {{-- View consultation if completed --}}
                            @if($appt->status === 'completed' && $appt->consultation)
                                <a href="{{ route('patient.consultations.show', $appt->consultation->id) }}"
                                   class="btn btn-sm btn-ghost"
                                   title="{{ app()->getLocale() === 'ar' ? 'عرض الاستشارة' : 'View Consultation' }}">
                                    <i class="ph-bold ph-file-text"></i>
                                    <span>{{ app()->getLocale() === 'ar' ? 'الاستشارة' : 'Consultation' }}</span>
                                </a>
                            @endif

                            {{-- Reschedule if cancellable --}}
                            @if(in_array($appt->status, ['pending', 'confirmed']))
                                <a href="{{ route('patient.appointments.reschedule.form', $appt->id) }}"
                                   class="btn btn-sm btn-outline"
                                   title="{{ app()->getLocale() === 'ar' ? 'تغيير الموعد' : 'Reschedule' }}">
                                    <i class="ph-bold ph-calendar-plus"></i>
                                    <span>{{ app()->getLocale() === 'ar' ? 'تغيير' : 'Reschedule' }}</span>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 48px; color: var(--text-muted);">
                        <i class="ph ph-calendar-blank" style="font-size: 40px; display: block; margin-bottom: 12px; opacity: .3;"></i>
                        <div style="font-size: 14px;">{{ app()->getLocale() === 'ar' ? 'لا توجد مواعيد' : 'No appointments found' }}</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($appointments->hasPages())
    <div class="card-footer" style="background: white;">{{ $appointments->links() }}</div>
    @endif
</div>
@endsection
