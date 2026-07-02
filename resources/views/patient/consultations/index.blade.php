@extends('layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'سجلاتي الطبية' : 'My Medical History')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ app()->getLocale() === 'ar' ? 'سجلاتي الطبية' : 'My Medical History' }}</h1>
        <p class="page-subtitle">{{ app()->getLocale() === 'ar' ? 'استشاراتك وصفاتك الطبية' : 'Your consultations and prescriptions' }}</p>
    </div>
</div>

@if($consultations->isEmpty())
<div class="card" style="padding: 64px; text-align: center; color: var(--text-muted);">
    <i class="ph ph-stethoscope" style="font-size: 48px; display: block; margin-bottom: 16px; opacity: .3;"></i>
    <div style="font-size: 16px; font-weight: 600; margin-bottom: 8px;">
        {{ app()->getLocale() === 'ar' ? 'لا توجد سجلات طبية' : 'No medical records yet' }}
    </div>
    <div style="font-size: 13px;">
        {{ app()->getLocale() === 'ar' ? 'ستظهر سجلاتك هنا بعد أول استشارة' : 'Your records will appear here after your first consultation' }}
    </div>
</div>
@else
<div style="display: flex; flex-direction: column; gap: 16px;">
    @foreach($consultations as $consult)
    <div class="card" style="padding: 20px;">
        <div style="display: flex; align-items: flex-start; gap: 16px;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(139,92,246,.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i class="ph-fill ph-stethoscope" style="color: #8b5cf6; font-size: 22px;"></i>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 8px;">
                    <div>
                        <div style="font-weight: 700; font-size: 15px; color: var(--text-primary);">{{ $consult->diagnosis }}</div>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                            {{ $consult->doctor?->display_name ?? '—' }}
                            &bull;
                            {{ $consult->created_at?->format('d M Y') }}
                        </div>
                    </div>
                    <div style="display: flex; gap: 8px; flex-shrink: 0;">
                        <a href="{{ route('patient.consultations.show', $consult->id) }}" class="btn btn-sm btn-ghost">
                            <i class="ph-bold ph-eye"></i>
                            <span>{{ app()->getLocale() === 'ar' ? 'عرض' : 'View' }}</span>
                        </a>
                        <a href="{{ route('patient.prescription.print', $consult->id) }}"
                           target="_blank"
                           class="btn btn-sm btn-outline">
                            <i class="ph-bold ph-printer"></i>
                            <span>{{ app()->getLocale() === 'ar' ? 'طباعة' : 'Print' }}</span>
                        </a>
                    </div>
                </div>

                {{-- Medication tags --}}
                @if($consult->medicationRecords->isNotEmpty())
                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;">
                    @foreach($consult->medicationRecords->take(4) as $med)
                    <span style="background: rgba(139,92,246,.08); color: #6d28d9; border: 1px solid rgba(139,92,246,.2); border-radius: 20px; padding: 2px 10px; font-size: 11px; font-weight: 500;">
                        {{ $med->name }}
                    </span>
                    @endforeach
                    @if($consult->medicationRecords->count() > 4)
                    <span style="color: var(--text-muted); font-size: 11px; align-self: center;">
                        +{{ $consult->medicationRecords->count() - 4 }}
                    </span>
                    @endif
                </div>
                @endif

                {{-- Vitals snippet --}}
                @if($consult->bp || $consult->temp || $consult->pulse)
                <div style="display: flex; gap: 16px; margin-top: 10px; font-size: 11px; color: var(--text-muted);">
                    @if($consult->bp)    <span>🩸 {{ $consult->bp }} mmHg</span>@endif
                    @if($consult->temp)  <span>🌡️ {{ $consult->temp }}°</span>@endif
                    @if($consult->pulse) <span>💓 {{ $consult->pulse }} bpm</span>@endif
                </div>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>

@if($consultations->hasPages())
<div style="margin-top: 16px;">{{ $consultations->links() }}</div>
@endif
@endif
@endsection
