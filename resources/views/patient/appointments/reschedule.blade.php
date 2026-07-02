@extends('layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تغيير الموعد' : 'Reschedule Appointment')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ app()->getLocale() === 'ar' ? 'تغيير الموعد' : 'Reschedule Appointment' }}</h1>
        <p class="page-subtitle">{{ $appointment->doctor?->display_name }} — {{ $appointment->clinic?->name }}</p>
    </div>
    <a href="{{ route('patient.appointments') }}" class="btn btn-outline">
        <i class="ph-bold ph-arrow-left"></i>
        <span>{{ app()->getLocale() === 'ar' ? 'رجوع' : 'Back' }}</span>
    </a>
</div>

<div style="max-width: 520px;">
    {{-- Current appointment info --}}
    <div class="card" style="padding: 20px; margin-bottom: 20px;">
        <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 12px; letter-spacing: .5px;">
            {{ app()->getLocale() === 'ar' ? 'الموعد الحالي' : 'Current Appointment' }}
        </div>
        <div style="display: flex; gap: 16px; align-items: center;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: rgba(59,130,246,.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i class="ph-bold ph-stethoscope" style="color: var(--primary); font-size: 20px;"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: 14px;">{{ $appointment->doctor?->display_name }}</div>
                <div style="font-size: 12px; color: var(--text-muted);" dir="ltr">
                    {{ $appointment->appointment_date?->format('d M Y') }}
                    &bull;
                    {{ $appointment->start_time ? \Carbon\Carbon::parse($appointment->start_time)->format('h:i A') : '' }}
                </div>
            </div>
            @if($appointment->status === 'confirmed')
                <span class="badge badge-primary" style="margin-inline-start: auto;">{{ app()->getLocale() === 'ar' ? 'مؤكد' : 'Confirmed' }}</span>
            @else
                <span class="badge badge-warning" style="margin-inline-start: auto;">{{ app()->getLocale() === 'ar' ? 'قيد الانتظار' : 'Pending' }}</span>
            @endif
        </div>
    </div>

    {{-- Reschedule form --}}
    <div class="card" style="padding: 24px;">
        <h3 style="font-size: 15px; font-weight: 700; margin: 0 0 20px;">
            <i class="ph-bold ph-calendar-plus" style="color: var(--primary); margin-inline-end: 6px;"></i>
            {{ app()->getLocale() === 'ar' ? 'الموعد الجديد' : 'New Appointment Time' }}
        </h3>

        <form action="{{ route('patient.appointments.reschedule', $appointment->id) }}" method="POST">
            @csrf @method('PATCH')

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'التاريخ الجديد' : 'New Date' }} <span style="color:var(--danger)">*</span></label>
                <input type="date"
                       name="date"
                       class="form-control @error('date') is-invalid @enderror"
                       value="{{ old('date') }}"
                       min="{{ today()->format('Y-m-d') }}"
                       required>
                @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الوقت الجديد' : 'New Time' }} <span style="color:var(--danger)">*</span></label>
                <input type="time"
                       name="time"
                       class="form-control @error('time') is-invalid @enderror"
                       value="{{ old('time') }}"
                       required>
                @error('time')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <a href="{{ route('patient.appointments') }}" class="btn btn-outline" style="flex: 1; justify-content: center;">
                    {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
                </a>
                <button type="submit" class="btn btn-primary" style="flex: 1; justify-content: center;">
                    <i class="ph-bold ph-check"></i>
                    <span>{{ app()->getLocale() === 'ar' ? 'تأكيد التغيير' : 'Confirm Reschedule' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
