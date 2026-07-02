@extends('layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تفاصيل الاستشارة' : 'Consultation Details')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ app()->getLocale() === 'ar' ? 'تفاصيل الاستشارة' : 'Consultation Details' }}</h1>
        <p class="page-subtitle">{{ $consultation->created_at?->format('d M Y') }}</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <a href="{{ route('patient.prescription.print', $consultation->id) }}"
           target="_blank"
           class="btn btn-outline">
            <i class="ph-bold ph-printer"></i>
            <span>{{ app()->getLocale() === 'ar' ? 'طباعة الروشتة' : 'Print Prescription' }}</span>
        </a>
        <a href="{{ route('patient.consultations') }}" class="btn btn-ghost">
            <i class="ph-bold ph-arrow-left"></i>
            <span>{{ app()->getLocale() === 'ar' ? 'رجوع' : 'Back' }}</span>
        </a>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">

    {{-- Doctor & Appointment info --}}
    <div class="card" style="padding: 20px;">
        <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 14px; letter-spacing: .5px;">
            {{ app()->getLocale() === 'ar' ? 'معلومات الطبيب' : 'Doctor Info' }}
        </div>
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: rgba(59,130,246,.1); display: flex; align-items: center; justify-content: center;">
                <i class="ph-bold ph-stethoscope" style="color: var(--primary); font-size: 20px;"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: 14px;">{{ $consultation->doctor?->display_name ?? '—' }}</div>
                <div style="font-size: 12px; color: var(--text-muted);">{{ $consultation->doctor?->specialty ?? '' }}</div>
            </div>
        </div>
        <div style="display: grid; gap: 8px; font-size: 13px;">
            <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'التاريخ:' : 'Date:' }}</span>
                <strong dir="ltr">{{ $consultation->created_at?->format('d M Y, h:i A') }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'العيادة:' : 'Clinic:' }}</span>
                <strong>{{ $consultation->clinic?->name ?? '—' }}</strong>
            </div>
        </div>
    </div>

    {{-- Vitals --}}
    <div class="card" style="padding: 20px;">
        <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 14px; letter-spacing: .5px;">
            {{ app()->getLocale() === 'ar' ? 'القياسات الحيوية' : 'Vital Signs' }}
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            @php
                $vitals = [
                    ['label_ar' => 'ضغط الدم', 'label_en' => 'Blood Pressure', 'value' => $consultation->bp,     'unit' => 'mmHg', 'icon' => '🩸'],
                    ['label_ar' => 'الحرارة',   'label_en' => 'Temperature',    'value' => $consultation->temp,   'unit' => '°',    'icon' => '🌡️'],
                    ['label_ar' => 'النبض',     'label_en' => 'Pulse',          'value' => $consultation->pulse,  'unit' => 'bpm',  'icon' => '💓'],
                    ['label_ar' => 'الوزن',     'label_en' => 'Weight',         'value' => $consultation->weight, 'unit' => 'kg',   'icon' => '⚖️'],
                    ['label_ar' => 'الطول',     'label_en' => 'Height',         'value' => $consultation->height, 'unit' => 'cm',   'icon' => '📏'],
                    ['label_ar' => 'SpO2',      'label_en' => 'SpO2',           'value' => $consultation->spo2,   'unit' => '%',    'icon' => '🫁'],
                ];
            @endphp
            @foreach($vitals as $vital)
            <div style="background: var(--surface-secondary, #f8fafc); border-radius: var(--radius-sm); padding: 10px;">
                <div style="font-size: 11px; color: var(--text-muted);">
                    {{ $vital['icon'] }} {{ app()->getLocale() === 'ar' ? $vital['label_ar'] : $vital['label_en'] }}
                </div>
                <div style="font-weight: 700; font-size: 14px; margin-top: 2px;" dir="ltr">
                    {{ $vital['value'] ?? '—' }} @if($vital['value']) <span style="font-size:11px;font-weight:400;color:var(--text-muted);">{{ $vital['unit'] }}</span>@endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Diagnosis & Treatment --}}
<div class="card" style="padding: 24px; margin-bottom: 20px;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div>
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 10px; letter-spacing: .5px;">
                {{ app()->getLocale() === 'ar' ? 'الأعراض' : 'Symptoms' }}
            </div>
            <p style="font-size: 14px; color: var(--text-primary); line-height: 1.6; margin: 0;">
                {{ $consultation->symptoms ?: '—' }}
            </p>
        </div>
        <div>
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 10px; letter-spacing: .5px;">
                {{ app()->getLocale() === 'ar' ? 'التشخيص' : 'Diagnosis' }}
            </div>
            <p style="font-size: 14px; color: var(--text-primary); line-height: 1.6; margin: 0; font-weight: 600;">
                {{ $consultation->diagnosis ?: '—' }}
            </p>
        </div>
        @if($consultation->treatment)
        <div style="grid-column: span 2;">
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 10px; letter-spacing: .5px;">
                {{ app()->getLocale() === 'ar' ? 'خطة العلاج' : 'Treatment Plan' }}
            </div>
            <p style="font-size: 14px; color: var(--text-primary); line-height: 1.6; margin: 0;">
                {{ $consultation->treatment }}
            </p>
        </div>
        @endif
        @if($consultation->notes)
        <div style="grid-column: span 2;">
            <div style="font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 10px; letter-spacing: .5px;">
                {{ app()->getLocale() === 'ar' ? 'ملاحظات' : 'Notes' }}
            </div>
            <p style="font-size: 14px; color: var(--text-muted); line-height: 1.6; margin: 0; font-style: italic;">
                {{ $consultation->notes }}
            </p>
        </div>
        @endif
    </div>
</div>

{{-- Prescription / Medications (Matching Doctor's Design) --}}
@if($consultation->medicationRecords->isNotEmpty())
<div style="margin-bottom: 24px;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
        <h3 style="font-size: 15px; font-weight: 700; margin: 0;">
            <i class="ph-bold ph-file-text" style="color: #0ea5e9; margin-inline-end: 6px;"></i>
            {{ app()->getLocale() === 'ar' ? 'الروشتة الطبية' : 'Medical Prescription' }}
        </h3>
        <a href="{{ route('patient.prescription.print', $consultation->id) }}" target="_blank" class="btn btn-sm btn-outline" style="font-size: 12px; border-color: #cbd5e1;">
            <i class="ph-bold ph-printer"></i>
            {{ app()->getLocale() === 'ar' ? 'طباعة' : 'Print' }}
        </a>
    </div>

    {{-- Embed the exact prescription sheet --}}
    <style>
        /* Embed prescription styles */
        @include('components.prescription.print-styles')
        
        .patient-rx-wrapper {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.04);
            border: 1px solid var(--border-color);
            overflow-x: auto;
            padding: 20px;
        }
        
        /* Ensure the sheet scales nicely or fits */
        .patient-rx-wrapper .rx-sheet {
            min-width: 600px; /* Prevent it from squishing too much on very small screens, allow scroll */
            margin: 0 auto;
            border: 1px solid #f1f5f9;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.02);
        }
    </style>
    
    <div class="patient-rx-wrapper">
        <div class="rx-sheet" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
            @include('prescriptions._sheet', [
                'consultation' => $consultation,
                'rx' => $rx,
                'clinic' => $consultation->clinic
            ])
        </div>
    </div>
</div>
@endif

{{-- ══ Doctor Rating Section ══ --}}
@if($consultation->doctor_id)
<div class="card" style="padding: 28px; margin-top: 20px;">
    <h3 style="font-size: 16px; font-weight: 700; margin: 0 0 6px;">
        <i class="ph-bold ph-star" style="color: #f59e0b; margin-inline-end: 8px;"></i>
        {{ app()->getLocale() === 'ar' ? 'تقييم الزيارة' : 'Rate Your Visit' }}
    </h3>
    <p style="font-size: 13px; color: var(--text-muted); margin: 0 0 24px;">
        {{ app()->getLocale() === 'ar'
            ? 'رأيك يساعدنا على تحسين الخدمة'
            : 'Your feedback helps us improve our service' }}
    </p>

    @if($review)
        {{-- Already reviewed --}}
        <div style="background: linear-gradient(135deg, #fefce8, #fffbeb); border: 1.5px solid #fde68a; border-radius: 12px; padding: 20px;">
            <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 10px;">
                @for($i = 1; $i <= 5; $i++)
                    <span style="font-size: 24px; color: {{ $i <= $review->rating ? '#f59e0b' : '#e5e7eb' }};">★</span>
                @endfor
                <span style="font-size: 13px; font-weight: 600; color: #92400e; margin-inline-start: 6px;">
                    {{ $review->rating }}/5
                </span>
            </div>
            @if($review->comment)
                <p style="font-size: 13px; color: #78350f; margin: 0; line-height: 1.6; font-style: italic;">
                    "{{ $review->comment }}"
                </p>
            @endif
            <div style="font-size: 11px; color: #a16207; margin-top: 8px;">
                <i class="ph-bold ph-check-circle"></i>
                {{ app()->getLocale() === 'ar' ? 'تم إرسال تقييمك' : 'Review submitted' }}
                · {{ $review->created_at->diffForHumans() }}
            </div>
        </div>

        <form method="POST" action="{{ route('patient.consultations.review', $consultation->id) }}" style="margin-top: 16px;">
            @csrf
            <input type="hidden" name="rating" id="ratingInput" value="{{ $review->rating }}">
            <input type="hidden" name="comment" value="{{ $review->comment }}">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span style="font-size: 13px; color: var(--text-muted);">
                    {{ app()->getLocale() === 'ar' ? 'تعديل تقييمك:' : 'Update your rating:' }}
                </span>
                <div class="star-rating" style="display: flex; gap: 4px; direction: ltr;">
                    @for($i = 1; $i <= 5; $i++)
                        <label class="star-label" data-value="{{ $i }}" style="font-size: 28px; cursor: pointer; color: {{ $i <= $review->rating ? '#f59e0b' : '#d1d5db' }}; transition: color .15s;">★</label>
                    @endfor
                </div>
                <button type="submit" class="btn btn-sm btn-outline" style="font-size: 12px;">
                    {{ app()->getLocale() === 'ar' ? 'تحديث' : 'Update' }}
                </button>
            </div>
        </form>
    @else
        {{-- New review form --}}
        @if(session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; color: #166534; font-size: 13px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-check-circle"></i> {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('patient.consultations.review', $consultation->id) }}" id="reviewForm">
            @csrf

            {{-- Star Rating --}}
            <div style="margin-bottom: 20px;">
                <div style="font-size: 13px; font-weight: 600; margin-bottom: 10px; color: var(--text-primary);">
                    {{ app()->getLocale() === 'ar' ? 'تقييمك للدكتور:' : 'Rate the doctor:' }}
                </div>
                <div class="star-rating" style="display: flex; gap: 6px; direction: ltr;">
                    @for($i = 1; $i <= 5; $i++)
                        <label class="star-label" data-value="{{ $i }}"
                               style="font-size: 40px; cursor: pointer; color: #d1d5db; transition: color .15s; user-select: none;">★</label>
                    @endfor
                </div>
                <input type="hidden" name="rating" id="ratingInput" value="">
                @error('rating')
                    <div style="color: #dc2626; font-size: 12px; margin-top: 4px;">{{ $message }}</div>
                @enderror
            </div>

            {{-- Comment --}}
            <div style="margin-bottom: 20px;">
                <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 8px; color: var(--text-primary);">
                    {{ app()->getLocale() === 'ar' ? 'تعليقك (اختياري):' : 'Your comment (optional):' }}
                </label>
                <textarea name="comment"
                          rows="3"
                          style="width: 100%; padding: 10px 14px; border: 1.5px solid var(--border-color); border-radius: 8px; font-size: 13px; font-family: inherit; resize: vertical; outline: none; transition: border-color .15s;"
                          placeholder="{{ app()->getLocale() === 'ar' ? 'اكتب تجربتك مع الدكتور...' : 'Share your experience with the doctor...' }}"
                          onfocus="this.style.borderColor='#2A7F62'"
                          onblur="this.style.borderColor='var(--border-color)'">{{ old('comment') }}</textarea>
            </div>

            <button type="submit" id="reviewSubmit" class="btn btn-accent" disabled
                    style="opacity: .5; cursor: not-allowed;">
                <i class="ph-bold ph-paper-plane-tilt"></i>
                {{ app()->getLocale() === 'ar' ? 'إرسال التقييم' : 'Submit Review' }}
            </button>
        </form>
    @endif
</div>
@endif

{{-- ══ Star Rating JS ══ --}}
<style>
.star-label:hover,
.star-label:hover ~ .star-label { color: #f59e0b !important; }
.star-rating:hover .star-label { color: #d1d5db; }
.star-rating .star-label:hover,
.star-rating .star-label:hover ~ .star-label { color: #f59e0b; }
</style>
<script>
document.querySelectorAll('.star-rating').forEach(function(container) {
    const stars = Array.from(container.querySelectorAll('.star-label'));
    const input = container.closest('form').querySelector('#ratingInput');
    const btn   = container.closest('form').querySelector('#reviewSubmit');

    stars.forEach(function(star, idx) {
        star.addEventListener('mouseenter', function() {
            stars.forEach((s, i) => s.style.color = i <= idx ? '#f59e0b' : '#d1d5db');
        });
        star.addEventListener('mouseleave', function() {
            const current = parseInt(input.value) || 0;
            stars.forEach((s, i) => s.style.color = i < current ? '#f59e0b' : '#d1d5db');
        });
        star.addEventListener('click', function() {
            const val = parseInt(star.dataset.value);
            input.value = val;
            stars.forEach((s, i) => s.style.color = i < val ? '#f59e0b' : '#d1d5db');
            if (btn) { btn.disabled = false; btn.style.opacity = '1'; btn.style.cursor = 'pointer'; }
        });
    });
});
</script>
@endsection

