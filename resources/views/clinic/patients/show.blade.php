@extends('layouts.app')

@section('title', __('clinic.patients.patient_profile'))

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('clinic.patients.patient_profile') }}</h1>
        <p class="page-subtitle">{{ __('clinic.patients.subtitle') }}</p>
    </div>
    <div class="page-header-actions">
        <a href="{{ route('clinic.patients.edit', $patient->id) }}" class="btn btn-primary">
            <i class="ph-bold ph-pencil-simple"></i>
            <span>{{ __('clinic.common.edit') }}</span>
        </a>
        <a href="{{ route('clinic.patients.index') }}" class="btn btn-ghost">
            <i class="ph-bold ph-arrow-left"></i>
            <span>{{ __('clinic.common.back') }}</span>
        </a>
    </div>
</div>

<div class="dashboard-grid" style="grid-template-columns: 350px 1fr; gap: 24px; align-items: start;">
    
    {{-- Sidebar: Basic & Insurance Info --}}
    <div style="display: flex; flex-direction: column; gap: 24px;">
        
        {{-- Profile Summary Card --}}
        <div class="card">
            <div class="card-body text-center" style="padding-top: 32px;">
                <div class="user-avatar-initials" style="width: 80px; height: 80px; font-size: 32px; background: linear-gradient(135deg, var(--clr-primary-500), var(--clr-primary-700)); margin: 0 auto 16px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);">
                    {{ mb_substr($patient->full_name, 0, 2) }}
                </div>
                <h2 class="fw-800 mb-4" style="font-size: 20px;">{{ $patient->full_name }}</h2>
                <p class="text-muted text-sm mb-16">{{ $patient->english_name }}</p>
                <div style="display: flex; justify-content: center; gap: 8px;">
                    <span class="badge {{ $patient->status == 'active' ? 'badge-success' : 'badge-danger' }}">
                        {{ $patient->status == 'active' ? __('clinic.common.active') : __('clinic.common.inactive') }}
                    </span>
                    <span class="badge badge-primary">{{ $patient->blood_type ?? '—' }}</span>
                </div>
            </div>
            <div class="card-footer" style="padding: 0; background: var(--clr-n-50); border-top: 1px solid var(--clr-n-100);">
                <div style="display: grid; grid-template-columns: 1fr 1fr; border-top: 1px solid var(--clr-n-100);">
                    <div style="padding: 16px; text-align: center; border-inline-end: 1px solid var(--clr-n-100);">
                        <div class="text-xs text-muted uppercase fw-700 mb-4">{{ __('clinic.patients.total_visits') }}</div>
                        <div class="fw-800 text-lg color-primary">{{ $patient->appointments->where('status', 'completed')->count() }}</div>
                    </div>
                    <div style="padding: 16px; text-align: center;">
                        <div class="text-xs text-muted uppercase fw-700 mb-4">{{ __('clinic.patients.gender') }}</div>
                        <div class="fw-800">{{ $patient->gender == 'male' ? __('clinic.patients.gender_male') : __('clinic.patients.gender_female') }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Contact Details --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('clinic.patients.basic_info') }}</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <div class="mb-16">
                    <div class="text-xs text-muted uppercase fw-700 mb-4">{{ __('clinic.patients.phone') }}</div>
                    <div class="fw-600" dir="ltr">{{ $patient->phone }}</div>
                </div>
                <div class="mb-16">
                    <div class="text-xs text-muted uppercase fw-700 mb-4">{{ __('clinic.patients.email') }}</div>
                    <div class="fw-600">{{ $patient->email ?? '—' }}</div>
                </div>
                <div class="mb-16">
                    <div class="text-xs text-muted uppercase fw-700 mb-4">{{ __('clinic.patients.dob') }}</div>
                    <div class="fw-600">
                        {{ $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->format('Y-m-d') : ($patient->age ? $patient->age . ' ' . __('clinic.patients.years') : '—') }}
                    </div>
                </div>
                <div>
                    <div class="text-xs text-muted uppercase fw-700 mb-4">{{ __('clinic.patients.address') }}</div>
                    <div class="fw-600">{{ $patient->address ?? '—' }}</div>
                </div>
            </div>
        </div>

        {{-- Insurance Card --}}
        <div class="card" style="background: linear-gradient(135deg, #1e293b, #0f172a); color: white; border: none;">
            <div class="card-header" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                <h3 class="card-title" style="color: white;">{{ __('clinic.patients.insurance_info') }}</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                @if($patient->company)
                    <div class="mb-16">
                        <div class="text-xs uppercase fw-700 mb-4" style="color: rgba(255,255,255,0.5);">{{ __('clinic.patients.insurance_company') }}</div>
                        <div class="fw-700 text-lg">{{ $patient->company }}</div>
                    </div>
                    <div class="mb-16">
                        <div class="text-xs uppercase fw-700 mb-4" style="color: rgba(255,255,255,0.5);">{{ __('clinic.patients.policy_name') }}</div>
                        <div class="fw-600">{{ $patient->policy_name }}</div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <div class="text-xs uppercase fw-700 mb-4" style="color: rgba(255,255,255,0.5);">{{ __('clinic.patients.class') }}</div>
                            <div class="fw-600">{{ $patient->class ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase fw-700 mb-4" style="color: rgba(255,255,255,0.5);">{{ __('clinic.patients.card_no') }}</div>
                            <div class="fw-600">{{ $patient->card_no ?? '—' }}</div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-16">
                        <i class="ph-bold ph-shield-slash" style="font-size: 32px; color: rgba(255,255,255,0.2); display: block; margin-bottom: 8px;"></i>
                        <span style="color: rgba(255,255,255,0.5);">{{ __('clinic.patients.not_registered') }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Main Area: Tabs --}}
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <div class="card" style="padding: 8px;">
            <div class="patient-profile-tabs">
                <a href="{{ route('clinic.patients.show', $patient->id) }}"
                   class="patient-profile-tab {{ !request('tab') || request('tab') === 'overview' ? 'is-active' : '' }}">
                    <i class="ph-bold ph-user"></i> {{ __('clinic.patients.tab_overview') }}
                </a>
                <a href="{{ route('clinic.patients.show', ['patient' => $patient->id, 'tab' => 'medical-history']) }}"
                   class="patient-profile-tab {{ request('tab') === 'medical-history' ? 'is-active' : '' }}">
                    <i class="ph-bold ph-note-pencil"></i> {{ __('clinic.patients.tab_medical_history') }}
                </a>
            </div>
        </div>

        @if(request('tab') === 'medical-history')
        <div class="card">
            <div class="card-header d-flex justify-between align-center flex-wrap gap-12">
                <h3 class="card-title">{{ __('clinic.patients.tab_medical_history') }}</h3>
                <span class="badge badge-neutral">{{ $histories->total() }} {{ __('clinic.patients.visits') }}</span>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('clinic.patients.show', $patient->id) }}" class="history-filter-form mb-16">
                    <input type="hidden" name="tab" value="medical-history">
                    <div class="history-filter-grid">
                        <input type="text" name="history_search" value="{{ request('history_search') }}"
                               class="form-control" placeholder="{{ __('clinic.patients.history_search_placeholder') }}">
                        <select name="history_doctor" class="form-control">
                            <option value="">{{ __('clinic.patients.history_all_doctors') }}</option>
                            @foreach($historyDoctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected(request('history_doctor') == $doctor->id)>
                                {{ $doctor->display_name }}
                            </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="ph-bold ph-magnifying-glass"></i> {{ __('clinic.common.search') }}
                        </button>
                    </div>
                </form>

                <div class="table-wrapper" style="border: none;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('clinic.patients.history_date') }}</th>
                                <th>{{ __('clinic.patients.history_doctor') }}</th>
                                <th>{{ __('clinic.patients.history_text') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($histories as $history)
                            <tr>
                                <td dir="ltr">
                                    <div class="fw-700">{{ $history->created_at->format('Y-m-d') }}</div>
                                    <div class="text-xs text-muted">{{ $history->created_at->format('H:i') }}</div>
                                </td>
                                <td>
                                    <div class="d-flex align-center gap-8">
                                        <div class="user-avatar-initials" style="width: 24px; height: 24px; font-size: 10px;">
                                            {{ mb_substr($history->doctor?->display_name ?? 'D', 0, 1) }}
                                        </div>
                                        <span class="fw-600">{{ $history->doctor?->display_name ?? '—' }}</span>
                                    </div>
                                </td>
                                <td style="line-height: 1.6;">{{ $history->history_text }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-40 text-muted">
                                    <i class="ph-bold ph-note-pencil" style="font-size: 40px; display: block; margin-bottom: 12px; opacity: 0.3;"></i>
                                    {{ __('clinic.patients.no_history_records') }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($histories->hasPages())
                <div class="mt-16">
                    {{ $histories->links() }}
                </div>
                @endif
            </div>
        </div>
        @else
        {{-- Timeline / Visits --}}
        <div class="card">
            <div class="card-header d-flex justify-between align-center">
                <h3 class="card-title">{{ __('clinic.patients.timeline') }}</h3>
                <span class="badge badge-neutral">{{ $patient->appointments->count() }} {{ __('clinic.patients.visits') }}</span>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-wrapper" style="border: none;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('clinic.appointments.date_time') }}</th>
                                <th>{{ __('clinic.appointments.doctor') }}</th>
                                <th>{{ __('clinic.appointments.status') }}</th>
                                <th style="text-align: end;">{{ __('clinic.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($patient->appointments->sortByDesc('appointment_date') as $appointment)
                            <tr>
                                <td dir="ltr">
                                    <div class="fw-700">{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('Y-m-d') }}</div>
                                    <div class="text-xs text-muted">{{ $appointment->start_time ? \Carbon\Carbon::parse($appointment->start_time)->format('h:i A') : '—' }}</div>
                                </td>
                                <td>
                                    <div class="d-flex align-center gap-8">
                                        <div class="user-avatar-initials" style="width: 24px; height: 24px; font-size: 10px;">
                                            {{ mb_substr($appointment->doctor?->display_name ?? 'D', 0, 1) }}
                                        </div>
                                        <span class="fw-600">{{ $appointment->doctor?->display_name ?? '—' }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if($appointment->status == 'completed')
                                        <span class="badge badge-success">{{ __('clinic.dashboard.completed') }}</span>
                                    @elseif($appointment->status == 'pending')
                                        <span class="badge badge-primary">{{ __('clinic.dashboard.pending') }}</span>
                                    @elseif($appointment->status == 'cancelled')
                                        <span class="badge badge-danger">{{ __('clinic.appointments.cancelled') }}</span>
                                    @else
                                        <span class="badge badge-neutral">{{ $appointment->status }}</span>
                                    @endif
                                </td>
                                <td style="text-align: end;">
                                    @if($appointment->status == 'completed')
                                        @php
                                            $consultation = \App\Models\core\Consultation::where('appointment_id', $appointment->id)->first();
                                        @endphp
                                        @if($consultation)
                                        <a href="{{ route('clinic.consultations.show', $consultation->id) }}" class="btn btn-sm btn-accent">
                                            <i class="ph-bold ph-eye"></i>
                                            <span>{{ __('clinic.consultations.print') }}</span>
                                        </a>
                                        @endif
                                    @elseif($appointment->status == 'confirmed')
                                        <a href="{{ route('clinic.consultations.create', $appointment->id) }}" class="btn btn-sm btn-primary">
                                            {{ __('clinic.appointments.start_consultation') }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-40 text-muted">
                                    <i class="ph-bold ph-calendar-blank" style="font-size: 40px; display: block; margin-bottom: 12px; opacity: 0.3;"></i>
                                    {{ __('clinic.patients.no_visits') }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

<style>
.patient-profile-tabs{display:flex;gap:8px;flex-wrap:wrap;}
.patient-profile-tab{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;font-size:14px;font-weight:600;color:var(--clr-n-600);text-decoration:none;transition:all .15s;}
.patient-profile-tab:hover{background:var(--clr-n-100);color:var(--clr-n-800);}
.patient-profile-tab.is-active{background:var(--clr-primary-50);color:var(--clr-primary-700);border:1px solid var(--clr-primary-200);}
.history-filter-grid{display:grid;grid-template-columns:1fr 220px auto;gap:12px;align-items:center;}
@media (max-width: 768px){.history-filter-grid{grid-template-columns:1fr;}}
</style>
@endsection
