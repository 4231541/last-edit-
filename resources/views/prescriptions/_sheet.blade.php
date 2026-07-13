@php
    $rx = $rx ?? \App\Support\PrescriptionPresenter::make($consultation, $clinic ?? null);
    $medications = $rx->medications();
    $clinicModel = $rx->clinic ?? $consultation->clinic;

    $historyFields = $rx->historyFields();
    $notesField = collect($historyFields)->firstWhere('label', 'Notes');
    $historyRows = collect($historyFields)->reject(fn ($f) => $f['label'] === 'Notes');

    $treatmentLines = collect(preg_split('/\r\n|\r|\n/', (string) ($rx->consultation->treatment ?? ''))
    )
        ->map(fn ($line) => trim($line))
        ->filter()
        ->values();

    // Vitals: only BP, Temp, Pulse for the clinical column
    $coreVitals = collect($rx->vitals())->filter(
        fn ($v) => in_array($v['label'], ['BP', 'Temp', 'Pulse'])
    )->values();
@endphp

<x-prescription.print-header
    :clinic="$clinicModel"
    :doctorName="'Dr. '.$rx->doctorName()"
    :doctorSpec="$rx->doctorSpecialty()"
    :doctorPhoto="$rx->doctorPhotoPath()"
    :doctorModel="$rx->consultation->doctor ?? null"
/>

{{-- ══════════════ PATIENT BAR (Arabic, RTL, no gender) ══════════════ --}}
<div class="rx-patient-bar" dir="rtl">
    <div class="rx-patient-cell rx-patient-cell--name">
        <div class="rx-patient-label">الاسم</div>
        <div class="rx-patient-value">{{ $rx->consultation->patient->full_name }}</div>
    </div>
    <div class="rx-patient-cell">
        <div class="rx-patient-label">السن</div>
        <div class="rx-patient-value">{{ $rx->patientAge() }}</div>
    </div>
    <div class="rx-patient-cell">
        <div class="rx-patient-label">العنوان</div>
        <div class="rx-patient-value">{{ $rx->patientAddress() ?? '—' }}</div>
    </div>
    <div class="rx-patient-cell">
        <div class="rx-patient-label">التاريخ</div>
        <div class="rx-patient-value">{{ $rx->visitDate() }}</div>
    </div>
</div>

@if($rx->isDetailedHistory())
    {{-- ══════════════ DETAILED HISTORY LAYOUT ══════════════ --}}
    <div class="rx-split">
        {{-- ══ LEFT: Clinical Info (1/3) ══ --}}
        <div class="rx-col-history">
            {{-- 1. الشكوى (Complaint) --}}
            @if($rx->plainSymptoms())
                <div class="rx-history-section-title">الشكوى</div>
                <div class="rx-history-complaint">{{ $rx->plainSymptoms() }}</div>
            @endif

            {{-- 2. التاريخ المرضي (History) - flexible --}}
            @if($historyRows->isNotEmpty())
                <div class="rx-history-section-title">التاريخ المرضي</div>
                @foreach($historyRows as $field)
                    <div class="rx-history-row">
                        <span class="rx-history-label">{{ $field['label'] }}:</span>
                        <span class="rx-history-value">{{ $field['value'] }}</span>
                    </div>
                @endforeach
                @if($notesField)
                    <div class="rx-history-notes">
                        <span class="rx-history-label">Notes:</span>
                        {{ $notesField['value'] }}
                    </div>
                @endif
            @endif

            {{-- 3. العلامات الحيوية (Vitals) --}}
            @if($coreVitals->isNotEmpty())
                <div class="rx-history-section-title" style="margin-top:10px;">العلامات الحيوية</div>
                <div class="rx-vitals-mini">
                    @foreach($coreVitals as $vital)
                        <div class="rx-vital-mini-item">
                            <span class="rx-vital-mini-label">{{ $vital['label'] }}</span>
                            <span class="rx-vital-mini-val">{{ $vital['value'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ══ RIGHT: Diagnosis + Treatment + Meds (2/3) ══ --}}
        <div class="rx-col-meds">
            @if($rx->consultation->diagnosis)
                <div class="rx-last-dx">
                    <span>التشخيص:</span> {{ $rx->consultation->diagnosis }}
                </div>
            @endif

            @if($treatmentLines->isNotEmpty())
                <div class="rx-treatment-block">
                    <span class="rx-treatment-label">خطة العلاج:</span>
                    @if($treatmentLines->count() > 1 || preg_match('/^\d+[\.\)]/', $treatmentLines->first()))
                        <ol>
                            @foreach($treatmentLines as $line)
                                <li>{{ preg_replace('/^\d+[\.\)]\s*/', '', $line) }}</li>
                            @endforeach
                        </ol>
                    @else
                        {{ $treatmentLines->first() }}
                    @endif
                </div>
            @endif

            @if($medications->isNotEmpty())
                <ol class="rx-simple-med-list">
                    @foreach($medications as $index => $med)
                        @php
                            $name         = is_array($med) ? ($med['name'] ?? '') : $med->name;
                            $dosage       = is_array($med) ? ($med['dosage'] ?? '') : ($med->dosage ?? '');
                            $frequency    = is_array($med) ? ($med['frequency'] ?? '') : ($med->frequency ?? '');
                            $duration     = is_array($med) ? ($med['duration'] ?? '') : ($med->duration ?? '');
                            $instructions = is_array($med) ? ($med['instructions'] ?? '') : ($med->instructions ?? '');
                            $details      = collect([$dosage, $frequency, $duration, $instructions])->filter()->implode(' — ');
                        @endphp
                        <li class="rx-simple-med-item">
                            <div class="rx-simple-med-name">{{ $index + 1 }}. {{ $name }}</div>
                            @if($details)
                                <div class="rx-simple-med-details">{{ $details }}</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="rx-no-meds">لا توجد أدوية مسجلة.</div>
            @endif
        </div>
    </div>

@else
    {{-- ══════════════ NON-DETAILED (PLAIN) LAYOUT ══════════════ --}}
    <div class="rx-split">
        {{-- ══ Clinical Info (1/3) ══ --}}
        @if($rx->plainSymptoms() || $coreVitals->isNotEmpty())
            <div class="rx-col-history">
                {{-- 1. الشكوى --}}
                @if($rx->plainSymptoms())
                    <div class="rx-history-section-title">الشكوى</div>
                    <div class="rx-history-complaint">{{ $rx->plainSymptoms() }}</div>
                @endif

                {{-- 2. العلامات الحيوية --}}
                @if($coreVitals->isNotEmpty())
                    <div class="rx-history-section-title" style="margin-top:10px;">العلامات الحيوية</div>
                    <div class="rx-vitals-mini">
                        @foreach($coreVitals as $vital)
                            <div class="rx-vital-mini-item">
                                <span class="rx-vital-mini-label">{{ $vital['label'] }}</span>
                                <span class="rx-vital-mini-val">{{ $vital['value'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($rx->consultation->notes)
                    <div class="rx-history-notes" style="margin-top:8px;">
                        <span class="rx-history-label">ملاحظات:</span>
                        {{ $rx->consultation->notes }}
                    </div>
                @endif
            </div>
        @endif

        {{-- ══ Medications (2/3) ══ --}}
        <div class="rx-col-meds">
            @if($rx->consultation->diagnosis)
                <div class="rx-last-dx">
                    <span>التشخيص:</span> {{ $rx->consultation->diagnosis }}
                </div>
            @endif

            @if($treatmentLines->isNotEmpty())
                <div class="rx-treatment-block">
                    <span class="rx-treatment-label">خطة العلاج:</span>
                    @if($treatmentLines->count() > 1 || preg_match('/^\d+[\.\)]/', $treatmentLines->first()))
                        <ol>
                            @foreach($treatmentLines as $line)
                                <li>{{ preg_replace('/^\d+[\.\)]\s*/', '', $line) }}</li>
                            @endforeach
                        </ol>
                    @else
                        {{ $treatmentLines->first() }}
                    @endif
                </div>
            @endif

            @if($medications->isNotEmpty())
                <ol class="rx-simple-med-list">
                    @foreach($medications as $index => $med)
                        @php
                            $name         = is_array($med) ? ($med['name'] ?? '') : $med->name;
                            $dosage       = is_array($med) ? ($med['dosage'] ?? '') : ($med->dosage ?? '');
                            $frequency    = is_array($med) ? ($med['frequency'] ?? '') : ($med->frequency ?? '');
                            $duration     = is_array($med) ? ($med['duration'] ?? '') : ($med->duration ?? '');
                            $instructions = is_array($med) ? ($med['instructions'] ?? '') : ($med->instructions ?? '');
                            $details      = collect([$dosage, $frequency, $duration, $instructions])->filter()->implode(' — ');
                        @endphp
                        <li class="rx-simple-med-item">
                            <div class="rx-simple-med-name">{{ $index + 1 }}. {{ $name }}</div>
                            @if($details)
                                <div class="rx-simple-med-details">{{ $details }}</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="rx-no-meds">لا توجد أدوية مسجلة.</div>
            @endif
        </div>
    </div>
@endif

{{-- ══════════════ INVESTIGATIONS BOX ══════════════ --}}
@if($rx->hasInvestigationsSection())
    <div class="rx-investigations-box">
        <div class="rx-box-title">الفحوصات والتحاليل</div>
        <div class="rx-inv-row">
            @foreach($rx->investigations() as $inv)
                <div class="rx-inv-item">
                    <span class="rx-inv-dot {{ $inv['checked'] ? 'is-checked' : '' }}"></span>
                    <span>{{ $inv['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- ══════════════ NEXT VISIT BOX ══════════════ --}}
<div class="rx-next-visit-box" dir="rtl">
    <div class="rx-next-visit-label">موعد الزيارة القادمة</div>
    <div class="rx-next-visit-value">
        @if($rx->nextVisit())
            <span>{{ $rx->consultation->next_visit->translatedFormat('l، d F Y') }}</span>
            @if($rx->nextVisitNote())
                <span class="rx-next-visit-note"> — {{ $rx->nextVisitNote() }}</span>
            @endif
        @else
            <span class="rx-next-visit-blank">___ / ___ / _______</span>
        @endif
    </div>
</div>
