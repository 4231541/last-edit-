@props([
    'clinic',
    'doctorName',
    'doctorSpec' => 'Specialist Physician',
    'tenantLogoUrl' => null,
])

@php
    use App\Support\PrescriptionPresenter;

    $clinicOneLogoUrl = PrescriptionPresenter::clinicOneLogoUrl();
    $tenantLogo = $tenantLogoUrl ?? $clinic->logoUrl();
@endphp

<header class="rxf-header">
    <div class="rxf-brand">
        <div class="rxf-logos">
            {{-- لوجو كلينك ون ثابت في كل الروشتات --}}
            @if($clinicOneLogoUrl)
                <img src="{{ $clinicOneLogoUrl }}" class="rxf-logo-platform" alt="ClinicOne" title="ClinicOne">
            @else
                <div class="rxf-rx-badge">Rx</div>
            @endif

            {{-- لوجو العيادة --}}
            @if($tenantLogo)
                <img src="{{ $tenantLogo }}" class="rxf-logo-tenant" alt="{{ $clinic->name }}">
            @endif
        </div>
        <div>
            <div class="rxf-clinic-name">{{ $clinic->name }}</div>
            <div class="rxf-clinic-sub">Medical Center &amp; Specialized Care</div>
        </div>
    </div>

    <div class="rxf-doctor">
        <div class="rxf-doctor-name">{{ $doctorName }}</div>
        <div class="rxf-doctor-spec">{{ $doctorSpec }}</div>
    </div>
</header>

<div class="rxf-divider"></div>
