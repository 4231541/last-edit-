@props([
    'clinic',
    'doctorName',
    'doctorSpec'  => 'Specialist Physician',
    'doctorPhoto' => null,
    'doctorModel' => null,
])

@php
    use App\Support\PrescriptionPresenter;

    $clinicOneLogoUrl = PrescriptionPresenter::clinicOneLogoUrl();
    $tenantLogoUrl = $clinic->logoUrl()
        ?? ($doctorPhoto ? asset('storage/'.$doctorPhoto) : null);

    // Use doctor-level phones first, fall back to clinic-level phones
    $clinicPhones = ($doctorModel && method_exists($doctorModel, 'clinicPhonesList'))
        ? $doctorModel->clinicPhonesList()
        : [];

    if (empty($clinicPhones)) {
        $clinicPhones = method_exists($clinic, 'phonesList') ? $clinic->phonesList() : [];
    }

    // Use doctor-level address first, fall back to clinic-level address
    $clinicAddress = $doctorModel?->address ?? $clinic->address;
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
                @if(!empty($clinicPhones))
                    <div class="rx-print-clinic-phones">
                        @foreach($clinicPhones as $phone)
                            <span class="rx-print-clinic-phone-item">&#9742; {{ $phone }}</span>
                        @endforeach
                    </div>
                @endif
                @if(!empty($clinicAddress))
                    <div class="rx-print-clinic-address">
                        <span>&#128205; {{ $clinicAddress }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="rx-print-hr"></div>
</header>
