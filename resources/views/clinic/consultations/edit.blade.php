@extends('layouts.app')
@section('title', __('clinic.consultations.start'))
@section('content')

{{-- ══════════════════ PROFESSIONAL PRESCRIPTION PRINT ══════════════════ --}}
@php
    $authDoc   = auth()->user()->doctor;
    $docName   = 'Dr. ' . ($authDoc?->name ?? auth()->user()->name);
    $docSpec   = $authDoc?->specialty ?? 'Specialist Physician';
    $docPhoto  = $authDoc?->photo_path ?? null;
    $patientAge = $patient->birth_date
        ? \Carbon\Carbon::parse($patient->birth_date)->age
        : ($patient->age ?? '—');
    $patientGender = ucfirst($patient->gender ?? '—');
@endphp
<div id="RX_PRINT">
    <div class="rx-sheet">
        <x-prescription.print-header
            :clinic="$clinic"
            :doctorName="$docName"
            :doctorSpec="$docSpec"
            :doctorPhoto="$docPhoto"
        />

        <div class="rx-patient-bar" dir="rtl">
            <div class="rx-patient-cell rx-patient-cell--name">
                <div class="rx-patient-label">الاسم</div>
                <div class="rx-patient-value">{{ $patient->full_name }}</div>
            </div>
            <div class="rx-patient-cell">
                <div class="rx-patient-label">السن</div>
                <div class="rx-patient-value">{{ $patientAge }}</div>
            </div>
            <div class="rx-patient-cell">
                <div class="rx-patient-label">العنوان</div>
                <div class="rx-patient-value">{{ $patient->address ?? '—' }}</div>
            </div>
            <div class="rx-patient-cell">
                <div class="rx-patient-label">التاريخ</div>
                <div class="rx-patient-value">{{ now()->format('Y-m-d') }}</div>
            </div>
        </div>

        <div id="rx_vitals_section" style="display:none;">
            <div class="rx-sec-label">⚕ Vital Signs</div>
            <div id="rx_vitals_grid" class="rx-vitals"></div>
        </div>

        <div id="rx_diagnosis_section" style="display:none;">
            <div class="rx-sec-label">🔬 Clinical Diagnosis</div>
            <div class="rx-diagnosis-box">
                <div id="rx_diagnosis_text" class="rx-diagnosis-text"></div>
            </div>
        </div>

        <div class="rx-med-header">
            <span class="rx-med-symbol">℞</span>
            <span class="rx-med-title">Medication Plan</span>
        </div>
        <div id="rx_meds_body" class="rx-med-table-wrap">
            <table class="rx-med-table">
                <thead>
                    <tr>
                        <th style="width:32px;">#</th>
                        <th>Medication</th>
                        <th>Dosage</th>
                        <th>Frequency</th>
                        <th>Duration</th>
                        <th>Instructions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="6" class="rx-med-empty">No medications prescribed.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═══════════════ MAIN VIEW ═══════════════ --}}

{{-- Consultation Header --}}
<div class="cs-header">
    <div class="cs-header-info">
        <div class="cs-patient-avatar">{{ mb_substr($patient->full_name, 0, 2) }}</div>
        <div>
            <div class="cs-header-label">{{ __('clinic.consultations.start') }}</div>
            <h1 class="cs-header-name">{{ $patient->full_name }}</h1>
            <div class="cs-header-meta">
                @if($patient->birth_date || $patient->age)
                    <span><i class="ph-bold ph-calendar-blank"></i> {{ $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->age : ($patient->age ?? '—') }} {{ __('clinic.patients.years') }}</span>
                @endif
                @if($patient->gender)
                    <span><i class="ph-bold ph-gender-intersex"></i> {{ ucfirst($patient->gender) }}</span>
                @endif
                @if($patient->blood_group)
                    <span class="cs-blood-badge">{{ $patient->blood_group }}</span>
                @endif
                <span><i class="ph-bold ph-calendar-check"></i> #{{ str_pad($appointment->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>
        </div>
    </div>
    <div class="cs-header-actions">
        <button type="button" onclick="handlePrint()" class="btn btn-accent" id="btn-print" style="display:none;">
            <i class="ph-bold ph-printer"></i>
            <span>{{ __('clinic.consultations.print') }}</span>
        </button>
        <a href="{{ route('clinic.queue.show') }}" class="btn btn-ghost">
            <i class="ph-bold ph-arrow-left"></i>
            <span>{{ __('clinic.queue.title') }}</span>
        </a>
    </div>
</div>

<form method="POST" action="{{ route('clinic.consultations.update', $consultation->id) }}" id="form-consultation">
    @csrf
    @method('PUT')
    <div class="cs-layout">

        {{-- ═══ SIDEBAR: Live Preview ═══ --}}
        <aside class="cs-sidebar">
            <div class="card cs-preview-card">
                <div class="card-header">
                    <h3 class="card-title"><i class="ph-bold ph-eye"></i> {{ app()->getLocale() === 'ar' ? 'معاينة الروشتة' : 'Prescription Preview' }}</h3>
                </div>
                <div class="card-body cs-preview-body" id="cs-live-preview">
                    <div class="cs-preview-empty">
                        <i class="ph-fill ph-prescription"></i>
                        <p>{{ app()->getLocale() === 'ar' ? 'أضف التشخيص والأدوية لعرض المعاينة' : 'Add diagnosis and medications to preview' }}</p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- ═══ MAIN ═══ --}}
        <div class="cs-main">


            @php $stepNum = 1; @endphp
            @foreach($prescriptionSchema as $block)
                @if(isset($block['enabled']) && $block['enabled'])
                    @switch($block['id'])
                        @case('symptoms')
                            {{-- Step: Symptoms --}}
                            <div class="card cs-step-card" id="block-symptoms">
                                <div class="card-header">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">{{ __('clinic.consultations.symptoms') }}</h3>
                                </div>
                                <div class="card-body">
                                    <div id="symptoms-list" class="dx-tags-container"></div>
                                    <input type="hidden" name="symptoms[]" id="field_symptoms_hidden">
                                    <div style="position:relative;">
                                        <div class="cs-input-wrap">
                                            <i class="ph-bold ph-activity cs-input-icon"></i>
                                            <input type="text" id="input_symptom" class="form-control cs-input-padded"
                                                   placeholder="Search symptom or type new..." autocomplete="off">
                                        </div>
                                        <div id="drop_symptom" class="dx-dropdown"></div>
                                    </div>
                                    <div class="d-flex gap-8 mt-8">
                                        <button type="button" class="btn btn-sm btn-primary" data-action="add-symptom">
                                            <i class="ph-bold ph-plus"></i> {{ app()->getLocale() === 'ar' ? 'إضافة عرض/شكوى' : 'Add Symptom' }}
                                        </button>
                                    </div>
                                    <p class="form-hint mt-8"><i class="ph-bold ph-keyboard" style="font-size:11px;"></i> Press Enter or click "+ Add" to save a new symptom.</p>
                                </div>
                            </div>
                            @break

                        @case('history')
                            {{-- Step: Patient Medical History --}}
                            <div class="card cs-step-card" id="block-history">
                                <div class="card-header">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">{{ __('clinic.consultations.patient_medical_history') }}</h3>
                                </div>
                                <div class="card-body">
                                    @if($previousHistories->isNotEmpty())
                                    <div class="ph-prev-section mb-16">
                                        <div class="ph-prev-header">
                                            <h4 class="ph-prev-title">{{ __('clinic.consultations.previous_history') }}</h4>
                                            @if($previousHistories->count() > 1)
                                            <button type="button" class="btn btn-sm btn-ghost" id="btn-toggle-main-histories" onclick="toggleMainHistories()">
                                                {{ __('clinic.consultations.show_all_histories') }}
                                            </button>
                                            @endif
                                        </div>
                                        <div id="main-histories-list" class="ph-prev-list">
                                            @foreach($previousHistories->take(1) as $history)
                                            <div class="ph-prev-item">
                                                <div class="ph-prev-meta">
                                                    <span><i class="ph-bold ph-calendar-blank"></i> {{ $history->created_at->format('Y-m-d H:i') }}</span>
                                                    <span><i class="ph-bold ph-stethoscope"></i> {{ $history->doctor?->display_name ?? '—' }}</span>
                                                </div>
                                                <div class="ph-prev-text">{{ $history->history_text }}</div>
                                            </div>
                                            @endforeach
                                            @foreach($previousHistories->skip(1) as $history)
                                            <div class="ph-prev-item ph-prev-item-extra" style="display:none;">
                                                <div class="ph-prev-meta">
                                                    <span><i class="ph-bold ph-calendar-blank"></i> {{ $history->created_at->format('Y-m-d H:i') }}</span>
                                                    <span><i class="ph-bold ph-stethoscope"></i> {{ $history->doctor?->display_name ?? '—' }}</span>
                                                </div>
                                                <div class="ph-prev-text">{{ $history->history_text }}</div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    @else
                                    <p class="text-sm text-muted mb-16">{{ __('clinic.consultations.no_previous_history') }}</p>
                                    @endif


                                    <div class="ph-add-section">
                                        @php $prevHistoryTexts = $previousHistories->pluck('history_text')->map(fn($t)=>trim((string)$t))->filter()->unique()->take(10)->values(); @endphp
                                        @if($prevHistoryTexts->isNotEmpty())
                                        <div class="dx-quick-group mb-12">
                                            <div class="dx-quick-label"><i class="ph-bold ph-clock-counter-clockwise"></i> {{ __('clinic.consultations.quick_pick_history') }}</div>
                                            <div class="dx-quick-chips">
                                                @foreach($prevHistoryTexts as $ht)
                                                <button type="button" class="dx-quick-chip" onclick="addHistoryFromChip(@js($ht))" title="{{ $ht }}">{{ \Illuminate\Support\Str::limit($ht, 42) }}</button>
                                                @endforeach
                                            </div>
                                        </div>
                                        @endif
                                        <label class="form-label fw-700">{{ __('clinic.consultations.history_pending') }}</label>
                                        <div id="pending-histories-list" class="ph-pending-list mb-12"></div>
                                        <div style="position:relative;">
                                            <div class="cs-input-wrap">
                                                <i class="ph-bold ph-note-pencil cs-input-icon"></i>
                                                <input type="text" id="input_history" class="form-control cs-input-padded"
                                                       placeholder="{{ __('clinic.consultations.history_placeholder') }}" autocomplete="off">
                                            </div>
                                            <div id="drop_history" class="dx-dropdown"></div>
                                        </div>
                                        <div class="d-flex gap-8 mt-8">
                                            <button type="button" class="btn btn-sm btn-primary" onclick="addPendingHistory()">
                                                <i class="ph-bold ph-plus"></i> {{ __('clinic.consultations.add_history') }}
                                            </button>
                                        </div>
                                        <div id="history-hidden-inputs"></div>
                                    </div>
                                </div>
                            </div>
                            @break

                        @case('vitals')
                            <div class="card cs-step-card" id="block-vitals">
                                <div class="card-header">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">{{ __('clinic.consultations.vital_signs') }}</h3>
                                </div>
                                <div class="card-body">
                                    <div class="vitals-grid">
                                        @foreach([
                                            'bp' => ['BP', 'mmHg', '120/80'],
                                            'temp' => ['Temp', '°C', '37.0'],
                                            'pulse' => ['Pulse', 'bpm', '72'],
                                            'hr' => ['HR', 'bpm', ''],
                                            'rr' => ['RR', '/min', ''],
                                            'spo2' => ['SpO2', '%', ''],
                                            'weight' => ['Weight', 'kg', ''],
                                            'height' => ['Height', 'cm', ''],
                                        ] as $field => [$label, $unit, $placeholder])
                                        <div class="vital-wrap">
                                            <label class="vital-label" for="v_{{ $field }}">{{ $label }} <span class="vital-unit">({{ $unit }})</span></label>
                                            <input type="text" name="{{ $field }}" id="v_{{ $field }}" class="form-control vital-input vital-field" placeholder="{{ $placeholder }}" autocomplete="off">
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @break

                        @case('diagnosis')
                            @if(isset($diagnosticTemplate) && count($diagnosticTemplate) > 0)
                                <div class="card cs-step-card" style="border: 2px solid var(--clr-primary-400);">
                                    <div class="card-header" style="background:var(--clr-primary-50);">
                                        <div class="cs-step-num" style="background:var(--clr-primary-500);"><i class="ph-bold ph-list-numbers"></i></div>
                                        <h3 class="card-title text-primary">أسئلة التشخيص (Diagnostic Template)</h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="diagnostic-questions-list">
                                            @foreach($diagnosticTemplate as $index => $question)
                                                <div class="form-group mb-12">
                                                    <label class="form-label text-sm fw-600 mb-4">{{ $question }}</label>
                                                    <input type="text" name="diagnostic_answers[{{ $question }}]" class="form-control" placeholder="إجابة السؤال..." autocomplete="off">
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                            
                            {{-- Step: Diagnosis --}}
                            {{-- Step: Diagnosis --}}
                            <div class="card cs-step-card" id="block-diagnosis">
                                <div class="card-header">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">{{ __('clinic.consultations.diagnosis') }}</h3>
                                    <span class="badge badge-primary dot" style="margin-inline-start:auto;">Smart Search</span>
                                </div>
                                <div class="card-body">
                                    <div id="box-dx-tags" class="dx-tags-container"></div>
                                    <input type="hidden" name="diagnosis" id="field_dx_hidden" required>
                                    <div style="position:relative;">
                                        <div class="cs-input-wrap">
                                            <i class="ph-bold ph-stethoscope cs-input-icon"></i>
                                            <input type="text" id="input_dx" class="form-control cs-input-padded"
                                                   placeholder="Search diagnosis or type new..." autocomplete="off">
                                        </div>
                                        <div id="drop_dx" class="dx-dropdown"></div>
                                    </div>
                                    <div class="d-flex gap-8 mt-8">
                                        <button type="button" class="btn btn-sm btn-primary" data-action="add-dx">
                                            <i class="ph-bold ph-plus"></i> {{ app()->getLocale() === 'ar' ? 'إضافة تشخيص' : 'Add Diagnosis' }}
                                        </button>
                                    </div>
                                    <p class="form-hint mt-8"><i class="ph-bold ph-keyboard" style="font-size:11px;"></i> Press Enter or click "+ Add" to save a new diagnosis.</p>

                                    {{-- Quick pick: patient's previous + clinic saved diagnoses (one click) --}}
                                    @if($patientDiagnoses->isNotEmpty())
                                    <div class="dx-quick-group mt-12">
                                        <div class="dx-quick-label"><i class="ph-bold ph-clock-counter-clockwise"></i> {{ __('clinic.consultations.patient_previous_diagnoses') }}</div>
                                        <div class="dx-quick-chips">
                                            @foreach($patientDiagnoses as $dx)
                                            <button type="button" class="dx-quick-chip is-prev" onclick="addDx(@js($dx))">{{ $dx }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif
                                    @if($diagnoses->isNotEmpty())
                                    <div class="dx-quick-group mt-12">
                                        <div class="dx-quick-label"><i class="ph-bold ph-bookmark-simple"></i> {{ __('clinic.consultations.saved_diagnoses') }}</div>
                                        <div class="dx-quick-chips dx-quick-scroll">
                                            @foreach($diagnoses as $dx)
                                            <button type="button" class="dx-quick-chip" onclick="addDx(@js($dx->name), {{ $dx->id }})">{{ $dx->name }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    {{-- Suggestions Container --}}
                                    <div id="suggestions-container" style="display:none; margin-top:16px; padding:12px; background:var(--clr-primary-50); border:1px dashed var(--clr-primary-300); border-radius:8px;"></div>
                                </div>
                            </div>
                            @break

                        @case('investigations')
                            {{-- Step: Investigations --}}
                            <div class="card cs-step-card" id="block-investigations">
                                <div class="card-header">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">Investigations (التحاليل والأشعة)</h3>
                                    <div style="margin-inline-start:auto; display:flex; gap:8px;">
                                        <button type="button" class="btn btn-sm btn-ghost" id="btn-toggle-fav-inv" onclick="toggleFavInvestigationsOnly(this)">
                                            <i class="ph-bold ph-star"></i> Show Favorites Only
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="investigations-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:16px;">
                                        @foreach($investigations as $category => $items)
                                            <div class="category-group" data-category="{{ $category }}" style="background:var(--clr-n-50); padding:12px; border-radius:8px; border:1px solid var(--clr-n-200);">
                                                <h4 style="font-size:13px; font-weight:700; color:var(--clr-primary-600); margin-bottom:8px; border-bottom:1px solid var(--clr-n-200); padding-bottom:4px;">{{ $category }}</h4>
                                                <div style="display:flex; flex-direction:column; gap:8px;">
                                                    @foreach($items as $item)
                                                        @php
                                                            $isFav = in_array($item->name, $favoriteInvestigations);
                                                        @endphp
                                                        <label class="investigation-item" data-fav="{{ $isFav ? 1 : 0 }}" style="display:flex; align-items:center; gap:8px; font-size:12px; cursor:pointer; user-select:none;">
                                                            <input type="checkbox" name="selected_investigations[]" value="{{ $item->name }}" class="investigation-checkbox" style="width:16px; height:16px; accent-color:var(--clr-primary-500);">
                                                            <span>{{ $item->name }}</span>
                                                            @if($isFav)
                                                                <i class="ph-fill ph-star" style="color:#f59e0b; font-size:11px;" title="Favorite"></i>
                                                            @endif
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div style="margin-top:16px; display:flex; gap:8px;">
                                        <input type="text" id="custom_investigation_input" class="form-control" placeholder="Add other investigation (تحليل/أشعة أخرى)..." style="font-size:12px;">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addCustomInvestigation()">
                                            <i class="ph-bold ph-plus"></i> Add
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @break

                        @case('medications')
                            {{-- Step: Medications --}}
                            <div class="card cs-step-card" id="block-medications">
                                <div class="card-header" style="flex-wrap:wrap;gap:10px;">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">{{ __('clinic.consultations.treatment') }}</h3>
                                    <div class="cs-med-actions">
                                        <button type="button" onclick="openLoadTemplate()" class="btn btn-sm btn-ghost">
                                            <i class="ph-bold ph-clipboard-text"></i> <span>Load</span>
                                        </button>
                                        <button type="button" onclick="openSaveTemplate()" class="btn btn-sm btn-ghost">
                                            <i class="ph-bold ph-floppy-disk"></i> <span>Save</span>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-primary" data-action="add-med">
                                            <i class="ph-bold ph-plus"></i> <span>{{ __('clinic.consultations.med_medication') }}</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Quick Add --}}
                                <div class="cs-quick-add">
                                    <i class="ph-fill ph-lightning-a" style="color:var(--clr-primary-500);font-size:18px;flex-shrink:0;"></i>
                                    <input type="text" id="quick_add_input" class="form-control" style="font-size:13px;"
                                           placeholder='Quick: "Panadol 500mg 2x 5d" → Enter'>
                                    <button type="button" onclick="quickAddMedication()" class="btn btn-sm btn-outline" style="white-space:nowrap;flex-shrink:0;">
                                        <i class="ph-bold ph-arrow-bend-down-left"></i> Parse
                                    </button>
                                </div>

                                <div style="overflow-x:auto;">
                                    <table class="table" id="table_meds" style="margin-bottom:0;min-width:880px;">
                                        <thead>
                                            <tr>
                                                <th style="width:36px;">#</th>
                                                <th style="min-width:280px;">{{ __('clinic.consultations.med_medication') }} <span class="text-danger">*</span></th>
                                                <th style="min-width:145px;">{{ __('clinic.consultations.med_frequency') }}</th>
                                                <th style="min-width:125px;">{{ __('clinic.consultations.med_route') }}</th>
                                                <th style="min-width:115px;">{{ __('clinic.consultations.med_duration') }}</th>
                                                <th style="min-width:125px;">{{ __('clinic.consultations.med_instructions') }}</th>
                                                <th style="width:72px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="meds_tbody">
                                            <tr id="meds_empty_state">
                                                <td colspan="7" class="cs-meds-empty">
                                                    <div class="cs-meds-empty-icon"><i class="ph-fill ph-pill"></i></div>
                                                    <p class="fw-600 mb-4">{{ __('clinic.consultations.no_medications') }}</p>
                                                    <p class="text-sm text-muted m-0">Use "+ {{ __('clinic.consultations.med_medication') }}" or Quick Add bar above</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @break

                        @case('notes')
                            {{-- Step: Private Notes --}}
                            <div class="card cs-step-card" id="block-notes">
                                <div class="card-header">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">{{ __('clinic.consultations.private_notes') }}</h3>
                                    <span class="badge badge-neutral" style="margin-inline-start:auto;font-size:11px;">
                                        <i class="ph-bold ph-lock" style="font-size:10px;"></i> {{ __('clinic.consultations.private_note_hint') }}
                                    </span>
                                </div>
                                <div class="card-body">
                                    <textarea name="notes" class="form-control" rows="2"
                                              placeholder="Private notes for medical staff only — will not appear on printed prescription..."></textarea>
                                </div>
                            </div>
                            @break

                        @default
                            {{-- Custom Block --}}
                            <div class="card cs-step-card" id="block-custom-{{ $block['id'] }}">
                                <div class="card-header">
                                    <div class="cs-step-num">{{ $stepNum++ }}</div>
                                    <h3 class="card-title">{{ $block['title'] }}</h3>
                                </div>
                                <div class="card-body">
                                    <textarea name="dynamic_data[{{ $block['id'] }}]" class="form-control" rows="2" placeholder="Enter details for {{ $block['title'] }}..."></textarea>
                                </div>
                            </div>
                            @break
                    @endswitch
                @endif
            @endforeach

            {{-- Next Visit Card --}}
            <div class="card cs-step-card" id="block-next-visit">
                <div class="card-header">
                    <div class="cs-step-num" style="background:linear-gradient(135deg,#0ea5e9,#0284c7);">
                        <i class="ph-bold ph-calendar-plus" style="font-size:14px;"></i>
                    </div>
                    <h3 class="card-title">موعد الزيارة القادمة</h3>
                    <span class="badge badge-neutral" style="margin-inline-start:auto;font-size:11px;">اختياري</span>
                </div>
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 2fr;gap:12px;align-items:end;">
                        <div>
                            <label class="form-label" for="next_visit">التاريخ</label>
                            <input type="date" name="next_visit" id="next_visit" class="form-control"
                                   min="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div>
                            <label class="form-label" for="next_visit_note">ملاحظة (اختياري)</label>
                            <input type="text" name="next_visit_note" id="next_visit_note" class="form-control"
                                   placeholder="مثال: مراجعة نتائج التحاليل، متابعة العلاج..." maxlength="500">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Submit Area --}}
            <div class="cs-submit-bar">
                <div class="cs-submit-info">
                    <i class="ph-fill ph-info" style="color:var(--clr-primary-500);font-size:20px;flex-shrink:0;"></i>
                    <div>
                        <div class="fw-700" style="font-size:14px;">{{ __('clinic.consultations.finish_btn') }}</div>
                        <div class="text-sm text-muted">Submitting will mark this appointment as <strong>Completed</strong> and lock the record.</div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary cs-submit-btn">
                    <i class="ph-bold ph-check-circle" style="font-size:22px;"></i>
                    <span>{{ __('clinic.consultations.finish_btn') }}</span>
                </button>
            </div>

        </div>{{-- /cs-main --}}
    </div>{{-- /cs-layout --}}
</form>
{{-- ═══ MODAL: Save Template ═══ --}}
<div id="modal-template-save" class="rx-modal-overlay" style="display:none;" onclick="if(event.target===this)closeModal('modal-template-save')">
    <div class="rx-modal">
        <div class="rx-modal-header">
            <h3><i class="ph-bold ph-floppy-disk"></i> Save as Template</h3>
            <button type="button" onclick="closeModal('modal-template-save')" class="btn-action"><i class="ph-bold ph-x"></i></button>
        </div>
        <div class="rx-modal-body">
            <label class="form-label">Template Name</label>
            <input type="text" id="template_name_input" class="form-control" placeholder="e.g. Respiratory Infection Standard" maxlength="255">
            <div class="form-hint mt-4">This template saves the current medication rows and is available only to you.</div>
        </div>
        <div class="rx-modal-footer">
            <button type="button" onclick="closeModal('modal-template-save')" class="btn btn-ghost">Cancel</button>
            <button type="button" onclick="confirmSaveTemplate()" class="btn btn-primary">
                <i class="ph-bold ph-floppy-disk"></i> Save Template
            </button>
        </div>
    </div>
</div>

{{-- ═══ MODAL: Load Template ═══ --}}
<div id="modal-template-load" class="rx-modal-overlay" style="display:none;" onclick="if(event.target===this)closeModal('modal-template-load')">
    <div class="rx-modal">
        <div class="rx-modal-header">
            <h3><i class="ph-bold ph-clipboard-text"></i> Load Template</h3>
            <button type="button" onclick="closeModal('modal-template-load')" class="btn-action"><i class="ph-bold ph-x"></i></button>
        </div>
        <div class="rx-modal-body" style="padding:0;">
            <div id="template_list" style="max-height:320px;overflow-y:auto;"></div>
        </div>
        <div class="rx-modal-footer">
            <button type="button" onclick="closeModal('modal-template-load')" class="btn btn-ghost">Cancel</button>
        </div>
    </div>
</div>

{{-- ═══ NOTIFICATION TOAST ═══ --}}
<div id="rx-toast" style="display:none;position:fixed;bottom:24px;right:24px;background:#2A7F62;color:#fff;padding:12px 20px;border-radius:10px;font-size:14px;font-weight:600;z-index:9999;box-shadow:0 4px 12px rgba(0,0,0,.2);"></div>

<style>
/* ══════════════════════════════════════
   CONSULTATION PAGE — UI STYLES
══════════════════════════════════════ */
.cs-layout,
.csh-layout,
.cs-header,
.csh-header {
    --clr-primary-50: #EAF7F2;
    --clr-primary-100: #d4f0e6;
    --clr-primary-200: #B7E4D4;
    --clr-primary-300: #3DBF8F;
    --clr-primary-400: #3DBF8F;
    --clr-primary-500: #2A7F62;
    --clr-primary-600: #2A7F62;
    --clr-primary-700: #1f6b52;
    --clr-primary-800: #1a5c47;
    --clr-primary-900: #1E293B;
    --clr-n-500: #64748B;
    --clr-n-700: #334155;
}

/* ── Page Header ── */
.cs-header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:24px;padding:20px 24px;background:#fff;border-radius:var(--radius-lg);border:1px solid var(--clr-n-200);box-shadow:0 2px 8px -2px rgba(0,0,0,.06);}
.cs-header-info{display:flex;align-items:center;gap:16px;}
.cs-header-actions{display:flex;gap:8px;align-items:center;}
.cs-patient-avatar{width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,var(--clr-primary-500),var(--clr-primary-700));color:#fff;font-size:20px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 14px -2px rgba(42,127,98,.35);}
.cs-header-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--clr-primary-500);margin-bottom:2px;}
.cs-header-name{font-size:22px;font-weight:800;color:var(--clr-n-900);margin:0 0 6px;}
.cs-header-meta{display:flex;align-items:center;flex-wrap:wrap;gap:12px;font-size:13px;color:var(--clr-n-500);}
.cs-header-meta span{display:flex;align-items:center;gap:5px;}
.cs-header-meta i{color:var(--clr-primary-400);}
.cs-blood-badge{background:var(--clr-danger-50,#fef2f2);color:var(--clr-danger-600,#dc2626);border:1px solid var(--clr-danger-200,#fecaca);border-radius:20px;padding:2px 10px;font-size:12px;font-weight:700;}

/* ── Layout ── */
.cs-layout{display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start;}
.cs-main{display:flex;flex-direction:column;gap:20px;}
.cs-sidebar{position:sticky;top:80px;}
.cs-preview-card{border-color:var(--clr-primary-200)!important;box-shadow:0 4px 18px -6px rgba(42,127,98,.15);}
.cs-preview-card .card-header{background:var(--clr-primary-50);border-bottom:1px solid var(--clr-primary-200);}
.cs-preview-card .card-title{font-size:14px;color:var(--clr-primary-700);display:flex;align-items:center;gap:8px;}
.cs-preview-body{padding:14px!important;min-height:180px;}
.cs-preview-empty{text-align:center;padding:24px 12px;color:var(--clr-n-500);}
.cs-preview-empty i{font-size:36px;color:var(--clr-primary-300);display:block;margin-bottom:10px;}
.cs-preview-empty p{font-size:12px;margin:0;line-height:1.6;}
.cs-preview-dx{background:var(--clr-primary-50);border:1px solid var(--clr-primary-200);border-inline-start:4px solid var(--clr-primary-500);border-radius:0 10px 10px 0;padding:10px 12px;margin-bottom:12px;}
.cs-preview-dx-label{font-size:9px;font-weight:800;color:var(--clr-primary-600);text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px;}
.cs-preview-dx-text{font-size:13px;font-weight:700;color:var(--clr-primary-900);line-height:1.5;}
.cs-preview-med{display:flex;gap:10px;padding:10px 0;border-bottom:1px dashed var(--clr-n-200);}
.cs-preview-med:last-child{border-bottom:none;padding-bottom:0;}
.cs-preview-med-num{width:24px;height:24px;border-radius:50%;background:var(--clr-primary-500);color:#fff;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.cs-preview-med-info{flex:1;}
.cs-preview-med-name{font-size:13px;font-weight:800;color:var(--clr-primary-900);margin-bottom:3px;}
.cs-preview-med-meta{font-size:11px;color:var(--clr-n-500);line-height:1.5;}
.rxp-dx-section{margin-bottom:14px;}
.rxp-dx-preview{border-inline-start:4px solid;padding:10px 14px;border-radius:0 8px 8px 0;font-size:14px;font-weight:700;color:#1E293B;line-height:1.5;}

/* ── Sidebar Patient Card ── */
.cs-patient-card .card-body{padding-top:24px!important;text-align:center;}
.cs-patient-top{position:relative;display:inline-block;margin-bottom:14px;}
.cs-sidebar-avatar{width:76px;height:76px;border-radius:50%;background:linear-gradient(135deg,var(--clr-primary-400),var(--clr-primary-700));color:#fff;font-size:26px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 20px -4px rgba(42,127,98,.4);}
.cs-online-dot{position:absolute;bottom:2px;right:2px;width:18px;height:18px;border-radius:50%;background:var(--clr-success-500,#22c55e);border:3px solid #fff;box-shadow:0 0 0 2px rgba(34,197,94,.2);}
.cs-sidebar-name{font-size:16px;font-weight:800;color:var(--clr-n-900);margin-bottom:3px;}
.cs-sidebar-en{font-size:12px;color:var(--clr-n-400);margin-bottom:14px;}
.cs-stat-chips{display:flex;flex-wrap:wrap;justify-content:center;gap:6px;margin-bottom:14px;}
.cs-chip{display:flex;align-items:center;gap:5px;background:var(--clr-n-50);border:1px solid var(--clr-n-200);border-radius:20px;padding:4px 10px;font-size:12px;font-weight:600;color:var(--clr-n-600);}
.cs-chip i{color:var(--clr-primary-500);font-size:12px;}
.cs-chip-blood{background:var(--clr-danger-50,#fef2f2);border-color:var(--clr-danger-200,#fecaca);color:var(--clr-danger-600,#dc2626);}
.cs-chip-blood i{color:var(--clr-danger-500,#ef4444);}
.cs-history-box{text-align:start;background:var(--clr-n-50);border:1px solid var(--clr-n-200);border-radius:10px;padding:12px;margin-top:8px;}
.cs-history-label{font-size:10px;font-weight:700;color:var(--clr-n-500);text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px;display:flex;align-items:center;gap:5px;}
.cs-history-text{font-size:12px;color:var(--clr-n-600);line-height:1.6;}
.cs-history-item{margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--clr-n-200);}
.cs-history-item:last-child{margin-bottom:0;padding-bottom:0;border-bottom:none;}
.cs-history-meta{font-size:10px;color:var(--clr-n-400);margin-bottom:4px;}
.cs-history-toggle{width:100%;margin-top:8px;}

/* ── Patient History ── */
.ph-prev-section{background:var(--clr-n-50);border:1px solid var(--clr-n-200);border-radius:10px;padding:14px;}
.ph-prev-header{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;}
.ph-prev-title{font-size:13px;font-weight:700;color:var(--clr-n-700);margin:0;}
.ph-prev-list{display:flex;flex-direction:column;gap:10px;}
.ph-prev-item{background:#fff;border:1px solid var(--clr-n-200);border-radius:8px;padding:10px 12px;}
.ph-prev-meta{display:flex;flex-wrap:wrap;gap:12px;font-size:11px;color:var(--clr-n-500);margin-bottom:6px;}
.ph-prev-meta span{display:flex;align-items:center;gap:4px;}
.ph-prev-text{font-size:13px;color:var(--clr-n-700);line-height:1.6;}
.ph-pending-list{display:flex;flex-direction:column;gap:8px;}
.ph-pending-item{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;background:var(--clr-primary-50);border:1px solid var(--clr-primary-200);border-radius:8px;padding:10px 12px;}
.ph-pending-text{font-size:13px;color:var(--clr-primary-900);line-height:1.5;flex:1;}
.ph-pending-remove{background:none;border:none;color:var(--clr-danger-500);cursor:pointer;font-size:18px;line-height:1;padding:0 4px;}

/* ── Vitals ── */
.vitals-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.vital-wrap{}
.vital-label{font-size:10px;font-weight:700;color:var(--clr-n-500);text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px;display:block;}
.vital-unit{font-weight:400;opacity:.65;font-size:9px;}
.vital-input{padding:7px 8px!important;font-size:13px!important;text-align:center;font-weight:600;}

/* ── Step cards ── */
.cs-step-card{}
.cs-step-num{width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--clr-primary-500),var(--clr-primary-700));color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 3px 10px -2px rgba(42,127,98,.4);}
.cs-step-muted{background:var(--clr-n-400)!important;box-shadow:none;}

/* ── Diagnosis ── */
.dx-tags-container{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;min-height:4px;}
.tag-dx{display:inline-flex;align-items:center;gap:6px;background:var(--clr-primary-50);color:var(--clr-primary-700);border:1px solid var(--clr-primary-200);border-radius:20px;padding:5px 14px;font-size:12px;font-weight:700;}
.tag-dx button{background:none;border:none;color:var(--clr-primary-400);cursor:pointer;font-size:15px;padding:0;margin-inline-start:4px;line-height:1;transition:color .15s;}
.tag-dx button:hover{color:var(--clr-danger-500);}
.cs-input-wrap{position:relative;}
.cs-input-icon{position:absolute;inset-inline-start:13px;top:50%;transform:translateY(-50%);color:var(--clr-n-400);font-size:16px;pointer-events:none;}
.cs-input-padded{padding-inline-start:40px!important;}
.dx-dropdown{display:none;position:absolute;top:calc(100% + 5px);inset-inline-start:0;inset-inline-end:0;background:#fff;border:1px solid var(--clr-n-200);border-radius:10px;box-shadow:0 12px 30px -6px rgba(0,0,0,.12);z-index:200;max-height:230px;overflow-y:auto;}
.dx-item{padding:10px 16px;cursor:pointer;font-size:13px;border-bottom:1px solid var(--clr-n-100);transition:background .12s;}
.dx-item:last-child{border-bottom:none;}
.dx-item:hover{background:var(--clr-n-50);color:var(--clr-primary-600);}
.dx-item-add{color:var(--clr-primary-600);font-weight:700;background:var(--clr-primary-50);}

/* ── Quick-pick chips (one-click diagnoses / history) ── */
.dx-quick-group{}
.dx-quick-label{font-size:11px;font-weight:700;color:var(--clr-n-500);text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px;display:flex;align-items:center;gap:6px;}
.dx-quick-label i{color:var(--clr-primary-500);}
.dx-quick-chips{display:flex;flex-wrap:wrap;gap:8px;}
.dx-quick-scroll{max-height:132px;overflow-y:auto;padding:2px;}
.dx-quick-chip{display:inline-flex;align-items:center;gap:5px;background:#fff;color:var(--clr-n-700);border:1px solid var(--clr-n-200);border-radius:20px;padding:6px 14px;font-size:12px;font-weight:600;cursor:pointer;transition:all .15s;line-height:1.2;}
.dx-quick-chip:hover{background:var(--clr-primary-50);border-color:var(--clr-primary-300);color:var(--clr-primary-700);transform:translateY(-1px);}
.dx-quick-chip::before{content:"\002B";font-weight:800;color:var(--clr-primary-400);}
.dx-quick-chip.is-prev{background:var(--clr-primary-50);border-color:var(--clr-primary-200);color:var(--clr-primary-700);}
.dx-quick-chip.is-prev::before{color:var(--clr-primary-500);}

/* ── Medications ── */
.cs-med-actions{display:flex;gap:8px;flex-wrap:wrap;margin-inline-start:auto;}
.cs-quick-add{display:flex;gap:10px;align-items:center;padding:12px 20px;background:var(--clr-n-50);border-top:1px solid var(--clr-n-100);border-bottom:1px solid var(--clr-n-100);}
.cs-meds-empty{text-align:center!important;padding:52px 20px!important;color:var(--clr-n-400);}
.cs-meds-empty-icon{font-size:44px;opacity:.3;margin-bottom:14px;}
.med-row-active td{vertical-align:middle;padding:6px 8px;}
.med-drop{position:absolute;top:calc(100% + 3px);left:0;right:0;background:#fff;border:1px solid var(--clr-n-200);border-radius:8px;box-shadow:0 8px 24px -4px rgba(0,0,0,.12);z-index:300;max-height:210px;overflow-y:auto;display:none;}
.med-suggest-item{padding:8px 13px;cursor:pointer;font-size:13px;border-bottom:1px solid var(--clr-n-50);display:flex;align-items:center;gap:7px;transition:background .1s;}
.med-suggest-item:last-child{border-bottom:none;}
.med-suggest-item:hover{background:var(--clr-n-50);}
.med-suggest-item.is-fav{background:#fffbeb;}
.med-suggest-new{color:var(--clr-primary-600);font-weight:600;background:var(--clr-primary-50);}
.med-suggest-new:hover{background:var(--clr-primary-100);}
.med-fav-btn{background:none;border:none;cursor:pointer;padding:4px 6px;border-radius:6px;color:#94a3b8;transition:all .15s;line-height:1;}
.med-fav-btn:hover{color:#f59e0b;background:#fffbeb;}
.med-fav-btn.is-favorite{color:#f59e0b;}

/* ── Submit Bar ── */
.cs-submit-bar{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 24px;background:#fff;border-radius:var(--radius-lg);border:1px solid var(--clr-n-200);box-shadow:0 4px 20px -4px rgba(0,0,0,.08);flex-wrap:wrap;}
.cs-submit-info{display:flex;align-items:center;gap:12px;}
.cs-submit-btn{padding:14px 36px!important;font-size:16px!important;font-weight:700!important;}

/* ── Modals ── */
.rx-modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1000;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(3px);}
.rx-modal{background:#fff;border-radius:18px;width:480px;max-width:calc(100vw - 32px);box-shadow:0 24px 64px -12px rgba(0,0,0,.3);overflow:hidden;}
.rx-modal-header{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--clr-n-100);}
.rx-modal-header h3{font-size:16px;font-weight:700;margin:0;display:flex;align-items:center;gap:8px;}
.rx-modal-body{padding:22px;}
.rx-modal-footer{display:flex;justify-content:flex-end;gap:8px;padding:16px 22px;border-top:1px solid var(--clr-n-100);}
.template-list-item{display:flex;align-items:center;gap:12px;padding:14px 22px;border-bottom:1px solid var(--clr-n-100);cursor:pointer;transition:background .15s;font-size:14px;}
.template-list-item:hover{background:var(--clr-primary-50);}
.template-list-item i{color:var(--clr-primary-500);}
.template-list-item .arrow{margin-inline-start:auto;color:var(--clr-n-400);}

@media (max-width: 960px){
    .cs-layout{grid-template-columns:1fr;}
    .cs-sidebar{position:static;order:-1;}
    .cs-header{flex-direction:column;align-items:flex-start;}
}

/* ══ PROFESSIONAL PRESCRIPTION DESIGN ══ */
#RX_PRINT { display: none; }
#RX_PRINT .rx-sheet { max-width: 794px; margin: 0 auto; box-shadow: none; }

@include('components.prescription.print-styles')

/* ══ PRINT ══ */
@media print {
    * { visibility: hidden !important; }
    #RX_PRINT { display: block !important; position: fixed !important; top: 0; left: 0; right: 0; width: 100%; background: #fff !important; visibility: visible !important; }
    #RX_PRINT * { visibility: visible !important; }
    @page { size: A4 portrait; margin: 10mm 12mm; }
}
</style>

<script>
const CONSULT_DOCTOR_ID = {{ (int) $appointment->doctor_id }};

function esc(str) {
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(str ?? ''));
    return d.innerHTML;
}

// ═══════════════ SYMPTOMS ═══════════════
let selectedSymptoms = [];
const availSymptoms = @json($symptoms->map(fn($s) => ['id' => $s->id, 'name' => $s->name]));

function renderSymptoms() {
    const c = document.getElementById('symptoms-list');
    const hidden = document.getElementById('field_symptoms_hidden');
    if (!c || !hidden) {
        return;
    }

    c.innerHTML = selectedSymptoms.map((s, i) => `
        <div class="tag-dx">
            <i class="ph-bold ph-activity"></i>
            <span>${esc(s.name)}</span>
            <button type="button" onclick="removeSymptom(${i})">×</button>
        </div>
    `).join('');
    hidden.value = selectedSymptoms.map(s => s.name).join('; ');
}

function removeSymptom(i) { selectedSymptoms.splice(i, 1); renderSymptoms(); }

function addSymptom(name, id = null) {
    const trimmed = name.trim();
    if (!trimmed || selectedSymptoms.some(s => s.name.toLowerCase() === trimmed.toLowerCase())) return;
    selectedSymptoms.push({ id, name: trimmed });
    renderSymptoms();
    document.getElementById('input_symptom').value = '';
    document.getElementById('drop_symptom').style.display = 'none';
}

function addSymptomFromInput() {
    const input = document.getElementById('input_symptom');
    const q = input?.value.trim();
    if (!q) {
        showToast(@json(app()->getLocale() === 'ar' ? 'اكتب العرض/الشكوى أولاً' : 'Type a symptom first'), '#ef4444');
        return;
    }
    const existing = availSymptoms.find(s => s.name.toLowerCase() === q.toLowerCase());
    if (existing) {
        addSymptom(existing.name, existing.id);
    } else {
        ajaxSaveSymptom(q);
    }
}

function ajaxSaveSymptom(name) {
    const trimmed = name.trim();
    if (!trimmed) {
        return Promise.reject(new Error('Empty symptom'));
    }

    if (selectedSymptoms.some(s => s.name.toLowerCase() === trimmed.toLowerCase())) {
        showToast(@json(app()->getLocale() === 'ar' ? 'العرض مضاف مسبقاً' : 'Symptom already added'), '#f59e0b');
        return Promise.resolve();
    }

    return fetch("{{ route('clinic.consultations.symptoms.store') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({ name: trimmed })
    })
    .then(async r => {
        const data = await r.json();
        if (!r.ok) {
            const msg = data.message || data.errors?.name?.[0] || 'Failed to save symptom';
            throw new Error(msg);
        }
        return data;
    })
    .then(d => {
        if (!d.name) throw new Error('Invalid symptom response');
        if (d.id && !availSymptoms.some(item => item.id === d.id)) {
            availSymptoms.push({ id: d.id, name: d.name });
        }
        addSymptom(d.name, d.id ?? null);
        showToast(@json(app()->getLocale() === 'ar' ? 'تم إضافة العرض ✓' : 'Symptom added ✓'));
    })
    .catch(err => {
        addSymptom(trimmed, null);
        showToast(err.message || @json(app()->getLocale() === 'ar' ? 'تمت الإضافة محلياً' : 'Added locally'), '#f59e0b');
    });
}

const sympInput = document.getElementById('input_symptom');
const sympDrop  = document.getElementById('drop_symptom');

if (sympInput) {
    sympInput.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        if (!q) { sympDrop.style.display = 'none'; return; }
        const matches = availSymptoms.filter(s => s.name.toLowerCase().includes(q));
        const exact   = availSymptoms.some(s => s.name.toLowerCase() === q);
        let html = matches.map(s => `<div class="dx-item" data-name="${esc(s.name)}" data-id="${s.id}">${esc(s.name)}</div>`).join('');
        if (!exact) html += `<div class="dx-item dx-item-add" data-is-new="1" data-name="${esc(this.value.trim())}"><i class="ph-bold ph-plus-circle"></i> + Add new: "<b>${esc(this.value.trim())}</b>"</div>`;
        sympDrop.innerHTML = html || '<div class="dx-item text-muted">No matches found</div>';
        sympDrop.style.display = 'block';
    });

    sympInput.addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        addSymptomFromInput();
    });
}

if (sympDrop) {
    sympDrop.addEventListener('mousedown', e => {
        e.preventDefault();
        const item = e.target.closest('.dx-item');
        if (!item) return;
        if (item.dataset.isNew === '1') {
            ajaxSaveSymptom(item.getAttribute('data-name') || '');
        } else {
            const id = item.dataset.id ? parseInt(item.dataset.id, 10) : null;
            addSymptom(item.getAttribute('data-name') || '', Number.isNaN(id) ? null : id);
        }
    });
}

document.addEventListener('click', e => {
    if (!e.target.closest('#input_symptom') && !e.target.closest('#drop_symptom')) {
        if (sympDrop) sympDrop.style.display = 'none';
    }
});

renderSymptoms();

// ═══════════════ PATIENT MEDICAL HISTORY ═══════════════
let pendingHistories = [];
let sidebarHistoriesExpanded = false;
let mainHistoriesExpanded = false;
let historySuggestTimer = null;

const historyInput = document.getElementById('input_history');
const historyDrop  = document.getElementById('drop_history');
const patientId    = {{ $patient->id }};

function toggleSidebarHistories() {
    sidebarHistoriesExpanded = !sidebarHistoriesExpanded;
    document.querySelectorAll('.cs-history-item-extra').forEach(el => {
        el.style.display = sidebarHistoriesExpanded ? 'block' : 'none';
    });
    const btn = document.getElementById('btn-toggle-sidebar-histories');
    if (btn) {
        btn.textContent = sidebarHistoriesExpanded
            ? @json(__('clinic.consultations.show_less_histories'))
            : @json(__('clinic.consultations.show_all_histories'));
    }
}

function toggleMainHistories() {
    mainHistoriesExpanded = !mainHistoriesExpanded;
    document.querySelectorAll('.ph-prev-item-extra').forEach(el => {
        el.style.display = mainHistoriesExpanded ? 'block' : 'none';
    });
    const btn = document.getElementById('btn-toggle-main-histories');
    if (btn) {
        btn.textContent = mainHistoriesExpanded
            ? @json(__('clinic.consultations.show_less_histories'))
            : @json(__('clinic.consultations.show_all_histories'));
    }
}

function renderPendingHistories() {
    const list = document.getElementById('pending-histories-list');
    const hidden = document.getElementById('history-hidden-inputs');
    if (!list || !hidden) {
        return;
    }

    if (!pendingHistories.length) {
        list.innerHTML = '<p class="text-sm text-muted m-0">{{ __('clinic.common.no_data') }}</p>';
        hidden.innerHTML = '';
        return;
    }

    list.innerHTML = pendingHistories.map((text, i) => `
        <div class="ph-pending-item">
            <div class="ph-pending-text">${esc(text)}</div>
            <button type="button" class="ph-pending-remove" onclick="removePendingHistory(${i})" title="{{ __('clinic.common.delete') }}">×</button>
        </div>
    `).join('');

    hidden.innerHTML = '';
    pendingHistories.forEach((text, i) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = `histories[${i}]`;
        input.value = text;
        hidden.appendChild(input);
    });
}

function addPendingHistory() {
    if (!historyInput) {
        return;
    }
    const text = historyInput.value.trim();
    if (text.length < 2) {
        showToast(@json(__('clinic.consultations.history_required')), '#dc2626');
        return;
    }
    if (pendingHistories.some(h => h.toLowerCase() === text.toLowerCase())) {
        showToast('This history entry is already added.', '#dc2626');
        return;
    }
    pendingHistories.push(text);
    historyInput.value = '';
    historyDrop.style.display = 'none';
    renderPendingHistories();
}

function removePendingHistory(index) {
    pendingHistories.splice(index, 1);
    renderPendingHistories();
}

// One-click re-add of a previous history entry for this patient.
function addHistoryFromChip(text) {
    const t = String(text ?? '').trim();
    if (!t) return;
    if (pendingHistories.some(h => h.toLowerCase() === t.toLowerCase())) {
        showToast(@json(app()->getLocale() === 'ar' ? 'مضاف بالفعل' : 'Already added'), '#f59e0b');
        return;
    }
    pendingHistories.push(t);
    renderPendingHistories();
    showToast(@json(app()->getLocale() === 'ar' ? 'تمت الإضافة ✓' : 'Added ✓'));
}
window.addHistoryFromChip = addHistoryFromChip;

function fetchHistorySuggestions(query) {
    fetch(`{{ route('clinic.histories.suggestions') }}?q=${encodeURIComponent(query)}&patient_id=${patientId}`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        const suggestions = data.suggestions || [];
        if (!suggestions.length) {
            historyDrop.innerHTML = '<div class="dx-item text-muted">{{ __('clinic.common.no_data') }}</div>';
            historyDrop.style.display = 'block';
            return;
        }
        historyDrop.innerHTML = suggestions.map(s => `
            <div class="dx-item" data-text="${esc(s)}">${esc(s)}</div>
        `).join('');
        historyDrop.style.display = 'block';
    });
}

if (historyInput) {
    historyInput.addEventListener('input', function () {
        const q = this.value.trim();
        clearTimeout(historySuggestTimer);
        if (q.length < 1) { historyDrop.style.display = 'none'; return; }
        historySuggestTimer = setTimeout(() => fetchHistorySuggestions(q), 250);
    });

    historyInput.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addPendingHistory();
        }
    });
}

if (historyDrop) {
    historyDrop.addEventListener('click', e => {
        const item = e.target.closest('.dx-item');
        if (!item || !item.dataset.text) return;
        historyInput.value = item.dataset.text;
        historyDrop.style.display = 'none';
    });
}

document.addEventListener('click', e => {
    if (!e.target.closest('#input_history') && !e.target.closest('#drop_history')) {
        if (historyDrop) historyDrop.style.display = 'none';
    }
});

renderPendingHistories();

// ═══════════════ DIAGNOSIS ═══════════════
let selectedDx = [];
const availDx = @json($diagnoses->map(fn($d) => ['id' => $d->id, 'name' => $d->name]));

function renderDxTags() {
    const c = document.getElementById('box-dx-tags');
    const hidden = document.getElementById('field_dx_hidden');
    if (!c || !hidden) {
        return;
    }

    c.innerHTML = selectedDx.map((d, i) => `
        <div class="tag-dx">
            <i class="ph-bold ph-stethoscope"></i>
            <span>${esc(d.name)}</span>
            <button type="button" onclick="removeDx(${i})">×</button>
        </div>
    `).join('');
    hidden.value = selectedDx.map(d => d.name).join('; ');
    checkPrintButton();
    updateRxPreview();
    if (typeof checkSuggestions === 'function') {
        checkSuggestions();
    }
}

function removeDx(i) { selectedDx.splice(i, 1); renderDxTags(); }

// Capitalize the first letter of each word (Latin only — Arabic left untouched).
function capitalizeDx(str) {
    return String(str ?? '').replace(/(^|\s)([a-z])/g, (m, p1, p2) => p1 + p2.toUpperCase());
}

function addDx(name, id = null) {
    const trimmed = capitalizeDx(String(name ?? '').trim());
    if (!trimmed || selectedDx.some(d => d.name.toLowerCase() === trimmed.toLowerCase())) return;
    selectedDx.push({ id, name: trimmed });
    renderDxTags();
    document.getElementById('input_dx').value = '';
    document.getElementById('drop_dx').style.display = 'none';
}

function addDxFromInput() {
    const input = document.getElementById('input_dx');
    const q = input?.value.trim();
    if (!q) {
        showToast(@json(app()->getLocale() === 'ar' ? 'اكتب التشخيص أولاً' : 'Type a diagnosis first'), '#ef4444');
        return;
    }
    const existing = availDx.find(d => d.name.toLowerCase() === q.toLowerCase());
    if (existing) {
        addDx(existing.name, existing.id);
    } else {
        ajaxSaveDx(q);
    }
}

function ajaxSaveDx(name) {
    const trimmed = name.trim();
    if (!trimmed) {
        return Promise.reject(new Error('Empty diagnosis'));
    }

    if (selectedDx.some(d => d.name.toLowerCase() === trimmed.toLowerCase())) {
        showToast(@json(app()->getLocale() === 'ar' ? 'التشخيص مضاف مسبقاً' : 'Diagnosis already added'), '#f59e0b');
        return Promise.resolve();
    }

    return fetch("{{ route('clinic.consultations.diagnoses.store') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({ name: trimmed })
    })
    .then(async r => {
        const data = await r.json();
        if (!r.ok) {
            const msg = data.message || data.errors?.name?.[0] || 'Failed to save diagnosis';
            throw new Error(msg);
        }
        return data;
    })
    .then(d => {
        if (!d.name) throw new Error('Invalid diagnosis response');
        if (d.id && !availDx.some(item => item.id === d.id)) {
            availDx.push({ id: d.id, name: d.name });
        }
        addDx(d.name, d.id ?? null);
        showToast(@json(app()->getLocale() === 'ar' ? 'تم إضافة التشخيص ✓' : 'Diagnosis added ✓'));
    })
    .catch(err => {
        addDx(trimmed, null);
        showToast(err.message || @json(app()->getLocale() === 'ar' ? 'تمت الإضافة محلياً' : 'Added locally'), '#f59e0b');
    });
}

const dxInput = document.getElementById('input_dx');
const dxDrop  = document.getElementById('drop_dx');

if (dxInput) {
    dxInput.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        if (!q) { dxDrop.style.display = 'none'; return; }
        const matches = availDx.filter(d => d.name.toLowerCase().includes(q));
        const exact   = availDx.some(d => d.name.toLowerCase() === q);
        let html = matches.map(d => `<div class="dx-item" data-name="${esc(d.name)}" data-id="${d.id}">${esc(d.name)}</div>`).join('');
        if (!exact) html += `<div class="dx-item dx-item-add" data-is-new="1" data-name="${esc(this.value.trim())}"><i class="ph-bold ph-plus-circle"></i> + Add new: "<b>${esc(this.value.trim())}</b>"</div>`;
        dxDrop.innerHTML = html || '<div class="dx-item text-muted">No matches found</div>';
        dxDrop.style.display = 'block';
    });

    dxInput.addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        addDxFromInput();
    });
}

if (dxDrop) {
    dxDrop.addEventListener('mousedown', e => {
        e.preventDefault();
        const item = e.target.closest('.dx-item');
        if (!item) return;
        if (item.dataset.isNew === '1') {
            ajaxSaveDx(item.getAttribute('data-name') || '');
        } else {
            const id = item.dataset.id ? parseInt(item.dataset.id, 10) : null;
            addDx(item.getAttribute('data-name') || '', Number.isNaN(id) ? null : id);
        }
    });
}

document.addEventListener('click', e => {
    if (!e.target.closest('#input_dx') && !e.target.closest('#drop_dx')) {
        if (dxDrop) dxDrop.style.display = 'none';
    }
});

// ═══════════════ MEDICATION SYSTEM ═══════════════
let medCounter = 0;
const FREQ = ['Once Daily','Twice Daily','Three times Daily','Four times Daily','Every 8 Hours','Every 12 Hours','Before Bedtime','As Needed (PRN)','Once Weekly'];
const ROUTE = ['فم (Oral)','حقن (Injection)','حقن وريدي (IV)','حقن عضلي (IM)','استنشاق (Inhale)','موضعي (Topical)','قطرة (Drops)','تحت اللسان'];
const DUR   = ['3 Days','5 Days','7 Days','10 Days','14 Days','1 Month','3 Months','Ongoing'];

function buildMedRowHTML(index) {
    return `
        <td class="fw-700 text-muted med-row-num" style="width:36px;">—</td>
        <td style="min-width:280px;position:relative;">
            <input type="hidden" name="medications[${index}][medication_id]" id="med_${index}_id" class="med-id-input">
            <input type="text"   name="medications[${index}][name]"          id="med_${index}_name"
                   class="form-control med-name-input" dir="auto" placeholder="Medicine name and dosage…" autocomplete="off" required style="font-size:13px;">
            <div class="med-drop" id="med_${index}_drop"></div>
        </td>
        <td style="min-width:150px;">
            <select name="medications[${index}][frequency]" class="form-control med-freq-input" style="font-size:13px;">
                <option value="">— Frequency —</option>
                ${FREQ.map(f => `<option value="${f}">${f}</option>`).join('')}
            </select>
        </td>
        <td style="min-width:130px;">
            <select name="medications[${index}][route]" class="form-control med-route-input" style="font-size:13px;">
                <option value="">— Route —</option>
                ${ROUTE.map(r => `<option value="${r}">${r}</option>`).join('')}
            </select>
        </td>
        <td style="min-width:120px;">
            <select name="medications[${index}][duration]" class="form-control med-dur-input" style="font-size:13px;">
                <option value="">— Duration —</option>
                ${DUR.map(d => `<option value="${d}">${d}</option>`).join('')}
            </select>
        </td>
        <td style="min-width:130px;">
            <input type="text" name="medications[${index}][instructions]" class="form-control med-instr-input" placeholder="e.g. After meals" style="font-size:13px;">
        </td>
        <td style="white-space:nowrap;padding:6px 8px;">
            <button type="button" class="med-fav-btn" id="med_${index}_fav" onclick="toggleFavMed(${index})" title="Favorite">
                <i class="ph-bold ph-star" style="font-size:16px;"></i>
            </button>
            <button type="button" class="btn-action delete" onclick="removeMedRow(${index})" style="padding:4px 6px;">
                <i class="ph-bold ph-x"></i>
            </button>
        </td>`;
}

function addMedRowFromData(index, data) {
    const emptyState = document.getElementById('meds_empty_state');
    const tbody = document.getElementById('meds_tbody');
    if (!tbody) {
        showToast(@json(app()->getLocale() === 'ar' ? 'قسم الأدوية غير متاح' : 'Medications section is not available'), '#ef4444');
        return;
    }

    if (emptyState) {
        emptyState.style.display = 'none';
    }
    const tr = document.createElement('tr');
    tr.id        = `med-row-${index}`;
    tr.className = 'med-row-active';
    tr.innerHTML = buildMedRowHTML(index);
    tbody.appendChild(tr);

    if (data.medication_id) document.getElementById(`med_${index}_id`).value   = data.medication_id;
    if (data.name)          document.getElementById(`med_${index}_name`).value = data.name;
    if (data.frequency)     tr.querySelector('.med-freq-input').value   = data.frequency;
    if (data.route)         tr.querySelector('.med-route-input').value  = data.route;
    if (data.duration)      tr.querySelector('.med-dur-input').value    = data.duration;
    if (data.instructions)  tr.querySelector('.med-instr-input').value  = data.instructions;
    if (data.is_favorite)   markFavoriteBtn(index, true);

    initMedAutocomplete(index);
    updateRowNumbers();
    checkPrintButton();
    updateRxPreview();
}

function addNewMedRow() {
    addMedRowFromData(medCounter++, {});
}

function removeMedRow(index) {
    const row = document.getElementById(`med-row-${index}`);
    if (row) row.remove();
    const emptyState = document.getElementById('meds_empty_state');
    if (emptyState && !document.querySelectorAll('tr.med-row-active').length) {
        emptyState.style.display = 'table-row';
    }
    updateRowNumbers();
    checkPrintButton();
    updateRxPreview();
}

function updateRowNumbers() {
    document.querySelectorAll('tr.med-row-active').forEach((row, i) => {
        const cell = row.querySelector('.med-row-num');
        if (cell) cell.textContent = i + 1;
    });
}

// ── Autocomplete ──
function initMedAutocomplete(index) {
    const nameInput = document.getElementById(`med_${index}_name`);
    const drop      = document.getElementById(`med_${index}_drop`);
    let debounce;

    nameInput.addEventListener('input', function () {
        document.getElementById(`med_${index}_id`).value = '';
        markFavoriteBtn(index, false);
        const q = this.value.trim();
        clearTimeout(debounce);
        updateRxPreview();
        if (q.length < 1) { drop.style.display = 'none'; return; }
        debounce = setTimeout(() => fetchMedSuggestions(q, index), 250);
    });

    nameInput.addEventListener('blur', function () {
        setTimeout(() => {
            drop.style.display = 'none';
            const name  = this.value.trim();
            const medId = document.getElementById(`med_${index}_id`).value;
            if (!name || medId) return;
            autoCreateMedication(name, index);
        }, 200);
    });

    nameInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') drop.style.display = 'none';
    });

    drop.addEventListener('mousedown', e => {
        e.preventDefault();
        const item = e.target.closest('.med-suggest-item');
        if (!item) return;
        if (item.dataset.medNew) {
            createAndSelectMedication(index, item.dataset.medName);
        } else if (item.dataset.medId) {
            selectMedication(index, parseInt(item.dataset.medId), item.dataset.medName, !!parseInt(item.dataset.medFav));
        }
    });

    document.addEventListener('click', e => {
        if (!e.target.closest(`#med-row-${index}`)) drop.style.display = 'none';
    });

    const row = nameInput.closest('tr');
    if (row) {
        row.querySelectorAll('.med-dosage-input, .med-freq-input, .med-route-input, .med-dur-input, .med-instr-input').forEach(el => {
            el.addEventListener('input', updateRxPreview);
            el.addEventListener('change', updateRxPreview);
        });
    }
}

function fetchMedSuggestions(query, index) {
    fetch(`{{ route('clinic.medications.search') }}?search=${encodeURIComponent(query)}&doctor_id=${CONSULT_DOCTOR_ID}`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.ok ? r.json() : [])
    .then(data => renderMedSuggestions(Array.isArray(data) ? data : [], index, query))
    .catch(() => renderMedSuggestions([], index, query));
}

function renderMedSuggestions(meds, index, query) {
    const drop = document.getElementById(`med_${index}_drop`);
    if (!document.getElementById(`med_${index}_name`).value.trim()) { drop.style.display = 'none'; return; }

    const exact = meds.find(m => m.name.toLowerCase() === query.toLowerCase());
    let html = meds.slice(0, 10).map(m => `
        <div class="med-suggest-item ${m.is_favorite ? 'is-fav' : ''}"
             data-med-id="${m.id}" data-med-name="${esc(m.name)}" data-med-fav="${m.is_favorite ? 1 : 0}" data-med-index="${index}">
            ${m.is_favorite ? '<i class="ph-fill ph-star" style="color:#f59e0b;font-size:12px;"></i>' : '<span style="width:18px;display:inline-block;"></span>'}
            <span style="${m.is_mine ? 'color:#2A7F62;font-weight:600;' : ''}">${esc(m.name)}</span>
        </div>
    `).join('');

    if (!exact) {
        html += `<div class="med-suggest-item med-suggest-new" data-med-new="1" data-med-index="${index}" data-med-name="${esc(query)}">
                    <i class="ph-bold ph-plus-circle"></i>
                    <span>Create: "<b>${esc(query)}</b>"</span>
                 </div>`;
    }
    drop.innerHTML = html || '<div class="med-suggest-item" style="color:#94a3b8;">No matches found</div>';
    drop.style.display = 'block';
}

function selectMedication(index, id, name, isFavorite) {
    document.getElementById(`med_${index}_id`).value   = id;
    document.getElementById(`med_${index}_name`).value = name;
    document.getElementById(`med_${index}_drop`).style.display = 'none';
    markFavoriteBtn(index, isFavorite);
    updateRxPreview();
}

function autoCreateMedication(name, index) {
    createAndSelectMedication(index, name);
}

function createAndSelectMedication(index, name) {
    const trimmed = name.trim();
    if (!trimmed) return;

    fetch('{{ route("clinic.medications.store") }}', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body:    JSON.stringify({ name: trimmed, doctor_id: CONSULT_DOCTOR_ID })
    })
    .then(async r => {
        const med = await r.json();
        if (!r.ok) throw new Error(med.message || 'Failed to save medication');
        return med;
    })
    .then(med => {
        if (!med.id) {
            document.getElementById(`med_${index}_name`).value = trimmed;
            updateRxPreview();
            return;
        }
        selectMedication(index, med.id, med.name, false);
    })
    .catch(err => {
        document.getElementById(`med_${index}_name`).value = trimmed;
        updateRxPreview();
        showToast(err.message || @json(app()->getLocale() === 'ar' ? 'تمت إضافة الدواء محلياً' : 'Medication added locally'), '#f59e0b');
    });
}

// ── Favorites ──
function toggleFavMed(index) {
    const medId = document.getElementById(`med_${index}_id`).value;
    if (!medId) { showToast('Select a medication first to mark as favorite', '#f59e0b'); return; }
    const btn = document.getElementById(`med_${index}_fav`);
    const isFav = btn.classList.contains('is-favorite');
    fetch(`/clinic/medications/${medId}/favorite`, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({ doctor_id: CONSULT_DOCTOR_ID })
    }).then(r => r.json()).then(data => {
        markFavoriteBtn(index, data.is_favorite);
        showToast(data.is_favorite ? 'Added to favorites ⭐' : 'Removed from favorites');
    });
}

function markFavoriteBtn(index, isFavorite) {
    const btn = document.getElementById(`med_${index}_fav`);
    if (!btn) return;
    btn.classList.toggle('is-favorite', isFavorite);
    btn.querySelector('i').className = isFavorite ? 'ph-fill ph-star' : 'ph-bold ph-star';
    btn.querySelector('i').style.fontSize = '16px';
}

// ── Quick Add Parser ──
const FREQ_MAP = {
    '1':1,'1x':1,'od':1,'once':1,
    '2':2,'2x':2,'bid':2,'twice':2,
    '3':3,'3x':3,'tid':3,'tds':3,
    '4':4,'4x':4,'qid':4,'qds':4,
};
const FREQ_LABELS = ['Once Daily','Twice Daily','Three times Daily','Four times Daily'];

function parseQuickAdd(text) {
    const parts = text.trim().split(/\s+/);
    const result = { name: '', dosage: '', frequency: '', duration: '' };
    const nameParts = [];

    for (const part of parts) {
        const lower = part.toLowerCase();

        // Duration: 5d, 7d, 2w, 1m
        if (/^\d+[dmwDMW]$/.test(part)) {
            const num  = parseInt(part);
            const unit = lower.slice(-1);
            if (unit === 'd') {
                const buckets = [[3,'3 Days'],[5,'5 Days'],[7,'7 Days'],[10,'10 Days'],[14,'14 Days']];
                const found = buckets.find(([n]) => num <= n);
                result.duration = found ? found[1] : '1 Month';
            } else if (unit === 'w') {
                result.duration = num <= 1 ? '7 Days' : '14 Days';
            } else if (unit === 'm') {
                result.duration = num === 1 ? '1 Month' : '3 Months';
            }
            continue;
        }

        // Frequency: 1x, 2x, bid…
        const freqKey = lower.replace('x', '');
        if (FREQ_MAP[lower] !== undefined || FREQ_MAP[freqKey] !== undefined) {
            const n = FREQ_MAP[lower] ?? FREQ_MAP[freqKey];
            result.frequency = FREQ_LABELS[n - 1] || 'Once Daily';
            continue;
        }



        nameParts.push(part);
    }

    result.name = nameParts.join(' ');
    return result;
}

const quickAddInput = document.getElementById('quick_add_input');
if (quickAddInput) {
    quickAddInput.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); quickAddMedication(); }
    });
}

function quickAddMedication() {
    const input = document.getElementById('quick_add_input');
    const text  = input.value.trim();
    if (!text) return;

    const parsed = parseQuickAdd(text);
    if (!parsed.name) { showToast('Could not parse medication name', '#ef4444'); return; }

    const index = medCounter++;
    addMedRowFromData(index, parsed);

    // Auto-create medication in DB in background
    createAndSelectMedication(index, parsed.name);
    input.value = '';
}

// ── Print Button Visibility ──
function checkPrintButton() {
    const btn = document.getElementById('btn-print');
    if (!btn) return;
    const hasDx   = selectedDx.length > 0;
    const hasMeds = document.querySelectorAll('tr.med-row-active').length > 0;
    btn.style.display = (hasDx || hasMeds) ? 'inline-flex' : 'none';
}

// ── Templates ──
function openSaveTemplate() {
    if (!document.querySelectorAll('tr.med-row-active').length) {
        showToast('Add medications first', '#f59e0b'); return;
    }
    document.getElementById('template_name_input').value = '';
    document.getElementById('modal-template-save').style.display = 'flex';
    setTimeout(() => document.getElementById('template_name_input').focus(), 50);
}

function confirmSaveTemplate() {
    const name = document.getElementById('template_name_input').value.trim();
    if (!name) { showToast('Enter a template name', '#f59e0b'); return; }

    const items = [];
    document.querySelectorAll('tr.med-row-active').forEach(row => {
        const medName = row.querySelector('.med-name-input').value.trim();
        if (!medName) return;
        items.push({
            medication_id: row.querySelector('.med-id-input').value || null,
            name:          medName,
            dosage:        row.querySelector('.med-dosage-input').value,
            frequency:     row.querySelector('.med-freq-input').value,
            route:         row.querySelector('.med-route-input').value,
            duration:      row.querySelector('.med-dur-input').value,
            instructions:  row.querySelector('.med-instr-input').value,
        });
    });

    fetch('{{ route("clinic.prescription-templates.store") }}', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body:    JSON.stringify({ name, items })
    }).then(r => r.json()).then(data => {
        closeModal('modal-template-save');
        showToast(`Template "${data.name}" saved ✓`);
    });
}

function openLoadTemplate() {
    const list = document.getElementById('template_list');
    list.innerHTML = '<div style="padding:20px;text-align:center;color:#94a3b8;">Loading…</div>';
    document.getElementById('modal-template-load').style.display = 'flex';

    fetch('{{ route("clinic.prescription-templates.index") }}', {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    }).then(r => r.json()).then(templates => {
        if (!templates.length) {
            list.innerHTML = '<div style="padding:30px;text-align:center;color:#94a3b8;">No templates saved yet.</div>';
            return;
        }
        list.innerHTML = templates.map(t => `
            <div class="template-list-item" data-tid="${t.id}">
                <i class="ph-bold ph-clipboard-text"></i>
                <span>${esc(t.name)}</span>
                <i class="ph-bold ph-arrow-right arrow"></i>
            </div>
        `).join('');
        list.addEventListener('click', e => {
            const item = e.target.closest('.template-list-item');
            if (item && item.dataset.tid) loadTemplate(parseInt(item.dataset.tid));
        });
    });
}

function loadTemplate(templateId) {
    fetch(`/clinic/prescription-templates/${templateId}/load`, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    }).then(r => r.json()).then(data => {
        // Clear current rows
        document.querySelectorAll('tr.med-row-active').forEach(r => r.remove());
        medCounter = 0;

        data.items.forEach(item => addMedRowFromData(medCounter++, item));

        if (document.querySelectorAll('tr.med-row-active').length) {
            document.getElementById('meds_empty_state').style.display = 'none';
        }

        closeModal('modal-template-load');
        showToast(`Template "${data.name}" loaded ✓`);
    });
}

// ═══════════════ INVESTIGATIONS & SUGGESTIONS ═══════════════
const suggestionRules = @json($suggestionRules ?? []);

function checkSuggestions() {
    const container = document.getElementById('suggestions-container');
    if (!container) return;

    const selectedNames = selectedDx.map(d => d.name.toLowerCase());
    const matchingRules = suggestionRules.filter(rule =>
        rule.trigger_type === 'diagnosis' &&
        rule.trigger_value &&
        selectedNames.includes(String(rule.trigger_value).toLowerCase())
    );

    if (matchingRules.length === 0) {
        container.style.display = 'none';
        return;
    }

    let html = '<div style="font-weight:700; font-size:12px; color:var(--clr-primary-700); margin-bottom:8px;"><i class="ph-fill ph-lightning"></i> Smart Suggestions:</div>';
    matchingRules.forEach(rule => {
        try {
            const data = typeof rule.suggestion_data === 'string'
                ? JSON.parse(rule.suggestion_data)
                : (rule.suggestion_data || {});
            if (!data || typeof data !== 'object') {
                return;
            }
            if (data.medications && data.medications.length > 0) {
            html += `<div style="margin-bottom:8px;">
                <span style="font-size:11px; font-weight:600; color:var(--clr-n-600);">Suggest Meds for "${esc(rule.trigger_value)}":</span>
                <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:4px;">`;
            data.medications.forEach(med => {
                html += `<button type="button" class="btn btn-xs btn-outline-primary" onclick="applyMedSuggestion(${JSON.stringify(med).replace(/"/g, '&quot;')})" style="font-size:10px; padding:2px 8px;">+ ${esc(med.name)}</button>`;
            });
            html += `</div></div>`;
        }
        if (data.investigations && data.investigations.length > 0) {
            html += `<div style="margin-bottom:8px;">
                <span style="font-size:11px; font-weight:600; color:var(--clr-n-600);">Suggest Investigations:</span>
                <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:4px;">`;
            data.investigations.forEach(inv => {
                html += `<button type="button" class="btn btn-xs btn-outline-primary" onclick="applyInvSuggestion('${esc(inv)}')" style="font-size:10px; padding:2px 8px;">+ ${esc(inv)}</button>`;
            });
            html += `</div></div>`;
        }
        } catch (error) {
            console.warn('Suggestion rule skipped', error);
        }
    });

    container.innerHTML = html;
    container.style.display = 'block';
}

function applyMedSuggestion(med) {
    const index = medCounter++;
    addMedRowFromData(index, med);
    createAndSelectMedication(index, med.name);
    showToast(`Added suggested medication: ${med.name}`);
}

function applyInvSuggestion(invName) {
    const checkboxes = document.querySelectorAll('.investigation-checkbox');
    let found = false;
    checkboxes.forEach(cb => {
        if (cb.value.toLowerCase() === invName.toLowerCase()) {
            cb.checked = true;
            found = true;
        }
    });
    if (!found) {
        // Add as custom investigation
        addCustomInvestigationWithName(invName, true);
    } else {
        showToast(`Checked suggested investigation: ${invName}`);
    }
}

function toggleFavInvestigationsOnly(btn) {
    const active = btn.classList.toggle('active');
    btn.innerHTML = active ? '<i class="ph-bold ph-star"></i> Show All' : '<i class="ph-bold ph-star"></i> Show Favorites Only';
    
    document.querySelectorAll('.investigation-item').forEach(el => {
        if (active && el.dataset.fav !== '1') {
            el.style.display = 'none';
        } else {
            el.style.display = 'flex';
        }
    });
    
    // Hide empty categories
    document.querySelectorAll('.category-group').forEach(group => {
        const visibleItems = Array.from(group.querySelectorAll('.investigation-item')).filter(el => el.style.display !== 'none');
        group.style.display = visibleItems.length === 0 ? 'none' : 'block';
    });
}

function addCustomInvestigation() {
    const input = document.getElementById('custom_investigation_input');
    const name = input.value.trim();
    if (!name) return;
    addCustomInvestigationWithName(name, true);
    input.value = '';
}

function addCustomInvestigationWithName(name, checked = false) {
    // Find "Other" category or create it
    let otherGroup = document.querySelector('.category-group[data-category="Other"]');
    if (!otherGroup) {
        const grid = document.querySelector('.investigations-grid');
        otherGroup = document.createElement('div');
        otherGroup.className = 'category-group';
        otherGroup.dataset.category = 'Other';
        otherGroup.style.cssText = 'background:var(--clr-n-50); padding:12px; border-radius:8px; border:1px solid var(--clr-n-200);';
        otherGroup.innerHTML = `<h4 style="font-size:13px; font-weight:700; color:var(--clr-primary-600); margin-bottom:8px; border-bottom:1px solid var(--clr-n-200); padding-bottom:4px;">Other</h4>
            <div class="items-list" style="display:flex; flex-direction:column; gap:8px;"></div>`;
        grid.appendChild(otherGroup);
    }
    
    const list = otherGroup.querySelector('.items-list') || otherGroup.querySelector('div');
    const label = document.createElement('label');
    label.className = 'investigation-item';
    label.dataset.fav = '0';
    label.style.cssText = 'display:flex; align-items:center; gap:8px; font-size:12px; cursor:pointer; user-select:none;';
    label.innerHTML = `<input type="checkbox" name="selected_investigations[]" value="${esc(name)}" class="investigation-checkbox" style="width:16px; height:16px; accent-color:var(--clr-primary-500);" ${checked ? 'checked' : ''}>
        <span>${esc(name)}</span>`;
    list.appendChild(label);
    showToast(`Added investigation: ${name}`);
}

// ── Modal helpers ──
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeModal('modal-template-save');
        closeModal('modal-template-load');
    }
});

// ── Toast ──
function showToast(msg, color = '#2A7F62') {
    const t = document.getElementById('rx-toast');
    t.textContent  = msg;
    t.style.background = color;
    t.style.display = 'block';
    clearTimeout(t._timer);
    t._timer = setTimeout(() => { t.style.display = 'none'; }, 3000);
}

// ═══════════════ PRINT HANDLER ═══════════════
function collectMedicationRows() {
    return Array.from(document.querySelectorAll('tr.med-row-active')).map(row => ({
        name: row.querySelector('.med-name-input')?.value?.trim() || '',
        dosage: row.querySelector('.med-dosage-input')?.value || '',
        frequency: row.querySelector('.med-freq-input')?.value || '',
        route: row.querySelector('.med-route-input')?.value || '',
        duration: row.querySelector('.med-dur-input')?.value || '',
        instructions: row.querySelector('.med-instr-input')?.value || '',
    })).filter(med => med.name);
}

function buildMedsPreviewHtml(rows) {
    if (!rows.length) {
        return '<tr><td colspan="6" class="rx-med-empty">No medications prescribed.</td></tr>';
    }

    return rows.map((med, idx) => `
        <tr>
            <td class="rx-med-num">${idx + 1}</td>
            <td class="rx-med-name">${esc(med.name)}</td>
            <td>${esc(med.dosage) || '—'}</td>
            <td>${esc(med.frequency) || '—'}</td>
            <td>${esc(med.duration) || '—'}</td>
            <td class="rx-med-instructions">${esc(med.instructions) || '—'}</td>
        </tr>
    `).join('');
}

function updateRxPreview() {
    const dxText = selectedDx.map(d => d.name).join('; ');
    const meds = collectMedicationRows();
    const live = document.getElementById('cs-live-preview');

    if (live) {
        if (!dxText && !meds.length) {
            live.innerHTML = `<div class="cs-preview-empty"><i class="ph-fill ph-prescription"></i><p>{{ app()->getLocale() === 'ar' ? 'أضف التشخيص والأدوية لعرض المعاينة' : 'Add diagnosis and medications to preview' }}</p></div>`;
        } else {
            let html = '';
            if (dxText) {
                html += `<div class="cs-preview-dx"><div class="cs-preview-dx-label">Clinical Diagnosis</div><div class="cs-preview-dx-text">${esc(dxText)}</div></div>`;
            }
            meds.forEach((med, idx) => {
                const meta = [med.dosage, med.frequency, med.duration, med.route, med.instructions].filter(Boolean).join(' · ');
                html += `<div class="cs-preview-med"><div class="cs-preview-med-num">${idx + 1}</div><div class="cs-preview-med-info"><div class="cs-preview-med-name">${esc(med.name)}</div>${meta ? `<div class="cs-preview-med-meta">${esc(meta)}</div>` : ''}</div></div>`;
            });
            live.innerHTML = html;
        }
    }

    const dxSection = document.getElementById('rx_diagnosis_section');
    const dxPreview = document.getElementById('rx_diagnosis_text');
    if (dxSection && dxPreview) {
        if (dxText) {
            dxPreview.textContent = dxText;
            dxSection.style.display = 'block';
        } else {
            dxSection.style.display = 'none';
            dxPreview.textContent = '';
        }
    }

    const vitals = [['bp','BP','mmHg'],['temp','Temp','°C'],['pulse','Pulse','bpm'],['hr','HR','bpm'],['rr','RR','/min'],['spo2','SpO2','%'],['weight','Weight','kg'],['height','Height','cm']];
    let vitHtml = '';
    vitals.forEach(([id, label, unit]) => {
        const input = document.getElementById('v_' + id);
        const val = input?.value?.trim();
        if (val) {
            vitHtml += `<div class="rx-vital-card"><div class="rx-vital-label">${label}</div><div class="rx-vital-value">${esc(val)} ${unit}</div></div>`;
        }
    });
    const vitSec = document.getElementById('rx_vitals_section');
    if (vitSec) {
        if (vitHtml) {
            document.getElementById('rx_vitals_grid').innerHTML = vitHtml;
            vitSec.style.display = 'block';
        } else {
            vitSec.style.display = 'none';
        }
    }

    const medsBody = document.getElementById('rx_meds_body');
    if (medsBody) {
        const tbody = medsBody.querySelector('tbody');
        if (tbody) {
            tbody.innerHTML = buildMedsPreviewHtml(meds);
        }
    }
}

function handlePrint() {
    updateRxPreview();
    window.print();
}

document.querySelectorAll('.vital-field').forEach(el => {
    el.addEventListener('input', updateRxPreview);
});

const consultationForm = document.getElementById('form-consultation');
if (consultationForm) {
    consultationForm.addEventListener('submit', function (e) {
        const dxInput = document.getElementById('input_dx');
        const pendingDx = dxInput?.value.trim();

        if (pendingDx && !selectedDx.some(d => d.name.toLowerCase() === pendingDx.toLowerCase())) {
            e.preventDefault();
            const existing = availDx.find(d => d.name.toLowerCase() === pendingDx.toLowerCase());
            if (existing) {
                addDx(existing.name, existing.id);
                consultationForm.requestSubmit();
            } else {
                ajaxSaveDx(pendingDx).then(() => consultationForm.requestSubmit());
            }
            return;
        }

        if (!document.getElementById('field_dx_hidden').value.trim()) {
            e.preventDefault();
            showToast(@json(app()->getLocale() === 'ar' ? 'أضف التشخيص أولاً' : 'Please add a diagnosis first'), '#ef4444');
            document.getElementById('block-diagnosis')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
}

updateRxPreview();

document.addEventListener('click', e => {
    if (e.target.closest('[data-action="add-dx"]')) {
        e.preventDefault();
        addDxFromInput();
        return;
    }

    if (e.target.closest('[data-action="add-med"]')) {
        e.preventDefault();
        addNewMedRow();
    }
});

window.addDxFromInput = addDxFromInput;
window.addNewMedRow = addNewMedRow;
window.addDx = addDx;
window.removeDx = removeDx;
window.ajaxSaveDx = ajaxSaveDx;
window.quickAddMedication = quickAddMedication;

// ── PREPOPULATE EDIT FORM ──
document.addEventListener('DOMContentLoaded', () => {
    // 1. Diagnosis
    const initDx = @json($consultation->diagnosis);
    if (initDx) {
        // Find existing or add as custom
        const existingDx = availDx.find(d => d.name.toLowerCase() === initDx.toLowerCase());
        if (existingDx) {
            addDx(existingDx.name, existingDx.id);
        } else {
            addDx(initDx, null);
        }
    }

    // 2. Symptoms
    const initSymptoms = @json($consultation->symptoms ? explode(', ', $consultation->symptoms) : []);
    initSymptoms.forEach(s => {
        if (s.trim()) {
            const existing = availSymptoms.find(x => x.name.toLowerCase() === s.toLowerCase());
            addSymptom(s.trim(), existing ? existing.id : null);
        }
    });

    // 3. Medications
    const initMeds = @json($consultation->medicationRecords);
    initMeds.forEach(med => {
        const index = medCounter++;
        addMedRowFromData(index, med);
    });

    // 4. Investigations
    const initInv = @json($consultation->dynamic_data['investigations'] ?? []);
    if (Array.isArray(initInv)) {
        initInv.forEach(val => {
            const checkbox = document.querySelector(`input.investigation-checkbox[value="${val}"]`);
            if (checkbox) checkbox.checked = true;
        });
    }

    // 5. Vitals
    ['bp', 'temp', 'pulse', 'hr', 'rr', 'spo2', 'weight', 'height'].forEach(v => {
        const input = document.getElementById(`v_${v}`);
        const val = @json($consultation)[v];
        if (input && val) input.value = val;
    });

    // 6. Notes & Next Visit
    const notesInput = document.querySelector('textarea[name="notes"]');
    if (notesInput) notesInput.value = @json($consultation->notes ?? '');
    
    const nextVisitInput = document.getElementById('next_visit');
    if (nextVisitInput) nextVisitInput.value = @json($consultation->next_visit ? $consultation->next_visit->format('Y-m-d') : '');
    
    const nextVisitNoteInput = document.getElementById('next_visit_note');
    if (nextVisitNoteInput) nextVisitNoteInput.value = @json($consultation->next_visit_note ?? '');

    // 7. Diagnostic template answers (stored in patient_histories, but for simplicity we skip filling them if not strictly needed in edit, or we can fetch them if needed. Actually it's stored in histories. We will leave it blank for now as it's not straightforwardly mapped without parsing.)

    updateRxPreview();
});
</script>
@endsection
