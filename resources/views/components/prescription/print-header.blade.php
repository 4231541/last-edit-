@props([
    'clinic',
    'doctorName',
    'doctorSpec' => 'Specialist Physician',
    'doctorPhoto' => null,
])

@php
    use App\Support\PrescriptionPresenter;

    $clinicOneLogoUrl = PrescriptionPresenter::clinicOneLogoUrl();
    $tenantLogoUrl = $clinic->logoUrl()
        ?? ($doctorPhoto ? asset('storage/'.$doctorPhoto) : null);
@endphp

<header class="rx-print-header">
    <div class="rx-print-header-inner">
        {{-- ══ LEFT: Logos + Clinic name ══ --}}
        <div class="rx-print-brand">
            <div class="rx-print-logos">
                {{-- لوجو كلينك ون --}}
                @if($clinicOneLogoUrl)
                    <img src="{{ $clinicOneLogoUrl }}" class="rx-print-logo rx-print-logo-c1" alt="ClinicOne" title="ClinicOne">
                @else
                    <div class="rx-print-rx-badge">Rx</div>
                @endif

                {{-- لوجو العيادة جمب لوجو كلينك ون بنفس المقاس --}}
                @if($tenantLogoUrl)
                    <img src="{{ $tenantLogoUrl }}" class="rx-print-logo rx-print-logo-c1" alt="{{ $clinic->name }}">
                @endif
            </div>
            <div class="rx-print-brand-text">
                <div class="rx-print-clinic-name">{{ $clinic->name }}</div>
                <div class="rx-print-clinic-sub">Medical Center &amp; Specialized Care</div>
            </div>
        </div>
    </div>
    <div class="rx-print-hr"></div>
</header>
