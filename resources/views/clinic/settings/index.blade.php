@extends('layouts.app')

@section('title', __('clinic.settings.title'))

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('clinic.settings.title') }}</h1>
        <p class="page-subtitle">{{ __('clinic.settings.subtitle') }}</p>
    </div>
</div>

<div class="dashboard-grid-50">

    {{-- Language Preference Card --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-globe" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.preferences') }} — {{ __('clinic.settings.language') }}
            </h3>
        </div>
        <div class="card-body">
            <p class="text-muted text-sm mb-16">{{ __('clinic.settings.language_subtitle') }}</p>
            <form action="{{ route('clinic.settings.locale') }}" method="POST">
                @csrf
                <div class="d-flex gap-12 mb-24" style="align-items: stretch; flex-wrap: wrap;">
                    <label class="d-flex align-center gap-8 cursor-pointer p-16 card mb-0" style="flex: 1; min-width: 140px; margin: 0; border: 2px solid {{ app()->getLocale() === 'en' ? 'var(--clr-primary-400)' : 'var(--clr-n-200)' }}; background: {{ app()->getLocale() === 'en' ? 'var(--clr-primary-50)' : 'transparent' }};">
                        <input type="radio" name="locale" value="en" {{ app()->getLocale() === 'en' ? 'checked' : '' }} onchange="this.form.submit()">
                        <div>
                            <span class="fw-700 d-block" style="line-height: 1.2;">🇬🇧 {{ __('clinic.settings.english') }}</span>
                            <span class="text-sm text-muted">English (LTR)</span>
                        </div>
                    </label>
                    <label class="d-flex align-center gap-8 cursor-pointer p-16 card mb-0" style="flex: 1; min-width: 140px; margin: 0; border: 2px solid {{ app()->getLocale() === 'ar' ? 'var(--clr-primary-400)' : 'var(--clr-n-200)' }}; background: {{ app()->getLocale() === 'ar' ? 'var(--clr-primary-50)' : 'transparent' }};">
                        <input type="radio" name="locale" value="ar" {{ app()->getLocale() === 'ar' ? 'checked' : '' }} onchange="this.form.submit()">
                        <div>
                            <span class="fw-700 d-block" style="line-height: 1.2;">🇪🇬 {{ __('clinic.settings.arabic') }}</span>
                            <span class="text-sm text-muted">العربية (RTL)</span>
                        </div>
                    </label>
                </div>
            </form>
        </div>
    </div>

    {{-- Account Info Card --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-user" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.profile') }}
            </h3>
        </div>
        <div class="card-body">
            <div class="form-group mb-16">
                <label class="form-label">{{ __('clinic.settings.name') }}</label>
                <div class="form-control" style="background: var(--clr-n-50); cursor: not-allowed;">{{ $user->name }}</div>
            </div>
            <div class="form-group">
                <label class="form-label">{{ __('clinic.settings.email') }}</label>
                <div class="form-control" dir="ltr" style="background: var(--clr-n-50); cursor: not-allowed;">{{ $user->email }}</div>
            </div>
        </div>
    </div>

    {{-- Doctor Photo Card --}}
    @if(auth()->user()->doctor)
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-camera" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.photo_title') }}
            </h3>
        </div>
        <div class="card-body">
            @if(auth()->user()->doctor->photo_path)
            <div class="mb-16 d-flex align-center gap-12">
                <img src="{{ asset('storage/' . auth()->user()->doctor->photo_path) }}"
                     style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid var(--clr-n-200);"
                     alt="{{ __('clinic.settings.photo_title') }}">
                <span class="text-sm text-muted">{{ __('clinic.settings.upload_photo') }}</span>
            </div>
            @endif
            <form action="{{ route('clinic.settings.photo') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-group mb-16">
                    <label class="form-label">{{ __('clinic.settings.upload_photo') }}</label>
                    <input type="file" name="photo" class="form-control" accept="image/jpg,image/jpeg,image/png,image/webp" required>
                    <div class="text-sm text-muted mt-4">{{ __('clinic.settings.photo_hint') }}</div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="ph-bold ph-upload-simple"></i>
                    {{ __('clinic.settings.save_photo') }}
                </button>
            </form>
        </div>
    </div>
    @endif

    {{-- Clinic Contact Card — all doctors --}}
    @if(auth()->user()->doctor)
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-phone" style="margin-inline-end: 8px;"></i>
                بيانات تواصل العيادة في الروشتة
            </h3>
        </div>
        <div class="card-body">
            <form action="{{ route('clinic.settings.clinic-phones') }}" method="POST">
                @csrf
                
                {{-- Address Field --}}
                <div class="form-group mb-16">
                    <label class="form-label" style="font-weight: 700;">عنوان العيادة في الروشتة</label>
                    <input type="text" name="clinic_address" class="form-control" 
                           value="{{ old('clinic_address', auth()->user()->doctor->address) }}" 
                           placeholder="مثال: القاهرة، مدينة نصر، شارع الطيران">
                    <div class="text-sm text-muted mt-4">هذا العنوان سيظهر في هيدر الروشتة المطبوعة.</div>
                </div>

                {{-- Phones Container --}}
                <div class="form-group mb-16">
                    <label class="form-label" style="font-weight: 700;">أرقام الهاتف في الروشتة</label>
                    <div id="doctor-phones-container" style="display:flex;flex-direction:column;gap:8px;">
                        @php
                            $doctorPhones = auth()->user()->doctor->clinicPhonesList();
                            if (empty($doctorPhones)) { $doctorPhones = ['']; }
                        @endphp
                        @foreach($doctorPhones as $dph)
                        <div class="d-flex gap-8 align-center doctor-phone-row">
                            <input type="text" name="clinic_phones[]" class="form-control" dir="ltr"
                                   value="{{ $dph }}" placeholder="01xxxxxxxxx" style="flex:1;">
                            <button type="button" class="btn btn-sm btn-ghost text-danger"
                                    onclick="removeDoctorPhone(this)" title="حذف الرقم">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-ghost mt-8" onclick="addDoctorPhone()"
                            id="add-doctor-phone-btn" style="{{ count($doctorPhones) >= 5 ? 'display:none;' : '' }}">
                        <i class="ph-bold ph-plus"></i> إضافة رقم آخر
                    </button>
                </div>

                <button type="submit" class="btn btn-primary mt-16" style="width:100%;">
                    <i class="ph-bold ph-floppy-disk"></i>
                    حفظ بيانات العيادة
                </button>
            </form>
        </div>
    </div>
    @endif

    {{-- Doctor Public Profile Info Card --}}
    @if(auth()->user()->doctor)
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-identification-card" style="margin-inline-end: 8px;"></i>
                البيانات العامة للطبيب (Public Profile)
            </h3>
        </div>
        <div class="card-body">
            <form action="{{ route('clinic.settings.public-profile') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-group mb-16">
                    <label class="form-label">النبذة التعريفية (Bio)</label>
                    <textarea name="bio" class="form-control" rows="3">{{ old('bio', auth()->user()->doctor->bio) }}</textarea>
                </div>
                <div class="form-group mb-16">
                    <label class="form-label">الشهادات العلمية (Qualifications)</label>
                    <input type="text" name="qualification" class="form-control" value="{{ old('qualification', auth()->user()->doctor->qualification) }}">
                </div>
                <div class="form-group mb-16">
                    <label class="form-label">سنوات الخبرة (Experience Years)</label>
                    <input type="number" name="experience_years" class="form-control" min="0" value="{{ old('experience_years', auth()->user()->doctor->experience_years) }}">
                </div>
                <div class="form-group mb-16">
                    <label class="form-label">صور العيادة والشهادات (Gallery Images)</label>
                    <input type="file" name="gallery_images[]" class="form-control" accept="image/jpg,image/jpeg,image/png,image/webp" multiple>
                    <div class="text-sm text-muted mt-4">يمكنك رفع صور متعددة للعيادة والشهادات (سيتم عرضها للمرضى).</div>
                </div>

                @if(!empty(auth()->user()->doctor->gallery_images))
                    <div class="mb-16">
                        <label class="form-label">الصور المرفوعة حالياً (اختر للحذف):</label>
                        <div class="d-flex flex-wrap gap-8 mt-8">
                            @foreach(auth()->user()->doctor->gallery_images as $idx => $img)
                                <label style="cursor: pointer; border: 1px solid var(--clr-n-200); border-radius: 8px; padding: 4px; display: inline-block; position: relative;">
                                    <input type="checkbox" name="delete_gallery_images[]" value="{{ $idx }}" style="position: absolute; top: 8px; right: 8px;">
                                    <img src="{{ asset('storage/' . $img) }}" style="height: 60px; border-radius: 4px;">
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="ph-bold ph-floppy-disk"></i>
                    حفظ البيانات العامة
                </button>
            </form>
        </div>
    </div>
    @endif

    {{-- Doctor Diagnostic Questions Template --}}
    @if(auth()->user()->doctor)
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-list-numbers" style="margin-inline-end: 8px;"></i>
                قالب أسئلة التشخيص (Diagnostic Template)
            </h3>
        </div>
        <div class="card-body">
            <form action="{{ route('clinic.settings.diagnostic-template') }}" method="POST">
                @csrf
                <p class="text-sm text-muted mb-16">أضف الأسئلة الثابتة التي تسألها عادة للمرضى أثناء التشخيص. ستظهر لك هذه الأسئلة تلقائياً في صفحة بدء الكشف لتتمكن من الإجابة عليها بسهولة، وسيتم حفظ الإجابات في التاريخ المرضي للمريض.</p>
                
                <div id="diagnostic-questions-container">
                    @php
                        $questions = auth()->user()->doctor->diagnostic_template ?? [];
                    @endphp
                    @forelse($questions as $index => $question)
                        <div class="form-group mb-12 d-flex gap-8 align-center diagnostic-q-row">
                            <input type="text" name="diagnostic_questions[]" class="form-control" value="{{ $question }}" placeholder="مثال: هل تعاني من أمراض مزمنة؟" required>
                            <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="this.closest('.diagnostic-q-row').remove()">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    @empty
                        <div class="form-group mb-12 d-flex gap-8 align-center diagnostic-q-row">
                            <input type="text" name="diagnostic_questions[]" class="form-control" placeholder="مثال: هل تعاني من أمراض مزمنة؟" required>
                            <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="this.closest('.diagnostic-q-row').remove()">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    @endforelse
                </div>

                <div class="mb-16">
                    <button type="button" class="btn btn-sm btn-ghost" onclick="addDiagnosticQuestion()">
                        <i class="ph-bold ph-plus"></i> إضافة سؤال جديد
                    </button>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="ph-bold ph-floppy-disk"></i>
                    حفظ قالب الأسئلة
                </button>
            </form>
        </div>
    </div>
    @endif

    {{-- Doctor Prices Card --}}
    @if(auth()->user()->doctor)
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-currency-circle-dollar" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.prices_title') }}
            </h3>
        </div>
        <div class="card-body">
            <form action="{{ route('clinic.settings.prices') }}" method="POST">
                @csrf
                <div class="form-group mb-16">
                    <label class="form-label">{{ __('clinic.settings.price_consultation') }}</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="{{ old('price', auth()->user()->doctor->price) }}">
                </div>
                <div class="form-group mb-16">
                    <label class="form-label">{{ __('clinic.settings.price_followup') }}</label>
                    <input type="number" step="0.01" name="followup_price" class="form-control" value="{{ old('followup_price', auth()->user()->doctor->followup_price) }}">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="ph-bold ph-floppy-disk"></i>
                    {{ __('clinic.settings.save_prices') }}
                </button>
            </form>
        </div>
    </div>

    {{-- Doctor Services Card --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-list-plus" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.services_title') }}
            </h3>
        </div>
        <div class="card-body">
            <form action="{{ route('clinic.settings.services.store') }}" method="POST" class="mb-24">
                @csrf
                <div class="d-flex gap-12 align-end">
                    <div class="form-group mb-0" style="flex: 2;">
                        <label class="form-label">{{ __('clinic.settings.service_name') }}</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group mb-0" style="flex: 1;">
                        <label class="form-label">{{ __('clinic.settings.price') }}</label>
                        <input type="number" step="0.01" name="price" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="height: 40px; margin-bottom: 2px;">
                        <i class="ph-bold ph-plus"></i>
                    </button>
                </div>
            </form>

            @if(auth()->user()->doctor->services->count() > 0)
                <div class="table-responsive">
                    <table class="table" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>{{ __('clinic.settings.service') }}</th>
                                <th>{{ __('clinic.settings.price') }}</th>
                                <th style="width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(auth()->user()->doctor->services as $service)
                            <tr>
                                <td>{{ $service->name }}</td>
                                <td>{{ $service->price }}</td>
                                <td>
                                    <form action="{{ route('clinic.settings.services.destroy', $service) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-ghost text-danger" onclick="return confirm('{{ __('clinic.settings.confirm_delete') }}')">
                                            <i class="ph-bold ph-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Prescription Branding Card — clinic admins only --}}
    @if(auth()->user()->doctor?->isClinicAdmin($clinic->id))
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-paint-bucket" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.branding_title') }}
            </h3>
        </div>
        <div class="card-body">
            {{-- Live preview strip --}}
            <div id="branding-preview" style="height:8px;border-radius:6px;margin-bottom:20px;background:linear-gradient(90deg,{{ $clinic->primaryColor() }},{{ $clinic->primaryColor() }});" ></div>

            <form action="{{ route('clinic.settings.branding') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="d-flex gap-16 flex-wrap">
                    <div class="form-group" style="flex:1;min-width:180px;">
                        <label class="form-label">{{ __('clinic.settings.rx_color') }}</label>
                        <div class="d-flex gap-8 align-center">
                            <input type="color" name="primary_color" id="colorPicker" class="form-control" style="width:60px;height:40px;padding:2px 4px;cursor:pointer;" value="{{ $clinic->primaryColor() }}">
                            <span id="colorHex" class="text-sm text-muted fw-600">{{ $clinic->primaryColor() }}</span>
                        </div>
                    </div>
                    <div class="form-group" style="flex:2;min-width:200px;">
                        <label class="form-label">{{ __('clinic.settings.clinic_phone') }}</label>
                        <div id="clinic-phones-container" style="display:flex;flex-direction:column;gap:8px;">
                            @php
                                $existingPhones = $clinic->phonesList();
                                if (empty($existingPhones)) { $existingPhones = ['']; }
                            @endphp
                            @foreach($existingPhones as $ph)
                            <div class="d-flex gap-8 align-center clinic-phone-row">
                                <input type="text" name="clinic_phones[]" class="form-control" dir="ltr"
                                       value="{{ $ph }}" placeholder="01xxxxxxxxx" style="flex:1;">
                                <button type="button" class="btn btn-sm btn-ghost text-danger"
                                        onclick="removeClinicPhone(this)" title="حذف الرقم">
                                    <i class="ph-bold ph-trash"></i>
                                </button>
                            </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-sm btn-ghost mt-8" onclick="addClinicPhone()"
                                id="add-phone-btn" style="{{ count($existingPhones) >= 5 ? 'display:none;' : '' }}">
                            <i class="ph-bold ph-plus"></i> إضافة رقم آخر
                        </button>
                        <div class="text-sm text-muted mt-4">يمكنك إضافة حتى 5 أرقام هاتف تظهر في هيدر الروشتة.</div>
                    </div>
                    <div class="form-group" style="flex:3;min-width:250px;">
                        <label class="form-label">{{ __('clinic.settings.clinic_address') }}</label>
                        <input type="text" name="clinic_address" class="form-control" value="{{ $clinic->address ?? '' }}" placeholder="{{ __('clinic.settings.clinic_address_placeholder') }}">
                    </div>
                </div>
                <div class="form-group mt-8">
                    <label class="form-label">{{ __('clinic.settings.clinic_logo') }}</label>
                    @if($clinic->logoUrl())
                    <div class="mb-8 d-flex align-center gap-12">
                        <img src="{{ $clinic->logoUrl() }}" style="height:56px;border-radius:10px;border:1px solid var(--clr-n-200);padding:4px;background:#fff;" alt="Logo">
                        <span class="text-sm text-muted">{{ __('clinic.settings.logo_hint') }}</span>
                    </div>
                    @endif
                    <input type="file" name="clinic_logo" class="form-control" accept="image/png,image/jpeg,image/svg+xml,image/webp">
                    @if(!$clinic->logoUrl())
                    <div class="text-sm text-muted mt-4">{{ __('clinic.settings.logo_hint') }}</div>
                    @endif
                </div>
                <button type="submit" class="btn btn-primary mt-8">
                    <i class="ph-bold ph-floppy-disk"></i>
                    {{ __('clinic.settings.save_branding') }}
                </button>
            </form>
        </div>
    </div>
    <script>
    (function() {
        const picker  = document.getElementById('colorPicker');
        const hex     = document.getElementById('colorHex');
        const preview = document.getElementById('branding-preview');
        if (!picker) return;
        picker.addEventListener('input', function () {
            hex.textContent = this.value;
            preview.style.background = 'linear-gradient(90deg,' + this.value + ',' + this.value + 'cc)';
        });
    })();

    function addClinicPhone() {
        const container = document.getElementById('clinic-phones-container');
        const rows = container.querySelectorAll('.clinic-phone-row');
        if (rows.length >= 5) return;
        const div = document.createElement('div');
        div.className = 'd-flex gap-8 align-center clinic-phone-row';
        div.innerHTML = `<input type="text" name="clinic_phones[]" class="form-control" dir="ltr" placeholder="01xxxxxxxxx" style="flex:1;">
            <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="removeClinicPhone(this)" title="حذف الرقم">
                <i class="ph-bold ph-trash"></i>
            </button>`;
        container.appendChild(div);
        if (container.querySelectorAll('.clinic-phone-row').length >= 5) {
            document.getElementById('add-phone-btn').style.display = 'none';
        }
    }

    function removeClinicPhone(btn) {
        const container = document.getElementById('clinic-phones-container');
        const rows = container.querySelectorAll('.clinic-phone-row');
        if (rows.length <= 1) {
            // Just clear the value instead of removing the last row
            btn.closest('.clinic-phone-row').querySelector('input').value = '';
            return;
        }
        btn.closest('.clinic-phone-row').remove();
        document.getElementById('add-phone-btn').style.display = '';
    }
    </script>
    @endif {{-- end clinic admin branding --}}

    {{-- Change Email Card --}}
    <div class="card" style="display: flex; flex-direction: column;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-envelope" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.change_email_title') }}
            </h3>
        </div>
        <div class="card-body" style="flex: 1; display: flex; flex-direction: column;">
            <form id="emailChangeForm" onsubmit="requestOtp(event, 'email_change')" style="flex: 1; display: flex; flex-direction: column;">
                <div class="form-group mb-16">
                    <label class="form-label" for="new_email">{{ __('clinic.settings.new_email') }}</label>
                    <input type="email" id="new_email" name="new_email" class="form-control" required dir="ltr" placeholder="new@email.com">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: auto; padding: 12px; height: 48px;">
                    <i class="ph-bold ph-paper-plane-tilt"></i>
                    {{ __('clinic.settings.request_otp') }}
                </button>
            </form>
        </div>
    </div>

    {{-- Change Password Card --}}
    <div class="card" style="display: flex; flex-direction: column;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-lock" style="margin-inline-end: 8px;"></i>
                {{ __('clinic.settings.security') }}
            </h3>
        </div>
        <div class="card-body" style="flex: 1; display: flex; flex-direction: column;">
            <form id="passwordChangeForm" onsubmit="requestOtp(event, 'password_change')" style="flex: 1; display: flex; flex-direction: column;">
                <div class="form-group mb-16">
                    <label class="form-label" for="new_password">{{ __('clinic.settings.new_password') }}</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8" dir="ltr">
                </div>
                <div class="form-group mb-16">
                    <label class="form-label" for="new_password_confirmation">{{ __('clinic.settings.confirm_password') }}</label>
                    <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" required minlength="8" dir="ltr">
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: auto; padding: 12px; height: 48px;">
                    <i class="ph-bold ph-paper-plane-tilt"></i>
                    {{ __('clinic.settings.request_otp') }}
                </button>
            </form>
    {{-- Prescription Template Layout Builder --}}
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-layout" style="margin-inline-end: 8px;"></i>
                Prescription Layout Builder (قالب الروشتة الديناميكي)
            </h3>
        </div>
        <div class="card-body">
            <p class="text-muted text-sm mb-16">
                قم بتفعيل/إلغاء تفعيل وترتيب الأقسام (Blocks) التي ترغب في ظهورها في الروشتة عند بدء الكشف على المريض.
            </p>
            
            <div class="d-flex gap-24 flex-wrap align-start">
                <div style="flex: 1; min-width: 280px;">
                    <div id="layout-blocks-list" style="display: flex; flex-direction: column; gap: 10px;">
                        <!-- Will be dynamically populated -->
                    </div>
                    
    {{-- Prescription Template Layout Builder --}}
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="ph-bold ph-layout" style="margin-inline-end: 8px;"></i>
                Prescription Layout Builder (قالب الروشتة الديناميكي)
            </h3>
        </div>
        <div class="card-body">
            <p class="text-muted text-sm mb-24">
                قم بسحب الأقسام (Blocks) من القائمة وإفلاتها لترتيب الروشتة الخاصة بك بالطريقة التي تفضلها عند الكشف على المريض.
            </p>
            
            <div class="d-flex gap-24 flex-wrap align-start builder-container">
                {{-- Left Pane: Available Blocks --}}
                <div style="flex: 1; min-width: 280px; max-width: 320px; background: var(--clr-n-50); border: 1px solid var(--clr-n-200); border-radius: 12px; display: flex; flex-direction: column;">
                    <div style="padding: 16px; border-bottom: 1px solid var(--clr-n-200); background: #fff; border-radius: 12px 12px 0 0;">
                        <h4 style="font-size: 14px; font-weight: 700; color: var(--clr-n-700); margin: 0; display: flex; align-items: center; gap: 6px;">
                            <i class="ph-bold ph-squares-four"></i> قائمة الأقسام (Available Blocks)
                        </h4>
                    </div>
                    <div id="available-blocks-list" style="padding: 16px; display: flex; flex-direction: column; gap: 10px; min-height: 200px;" 
                         ondragover="dragOver(event)" ondrop="dropToAvailable(event)">
                        <!-- Populated via JS -->
                    </div>
                    
                    {{-- Custom Block Creator --}}
                    <div class="p-16" style="border-top: 1px solid var(--clr-n-200); background: #fff; border-radius: 0 0 12px 12px;">
                        <label class="form-label fw-700" style="font-size:12px; color:var(--clr-primary-700);">إضافة قسم مخصص (Add Custom Block)</label>
                        <div class="d-flex gap-8 mt-4">
                            <input type="text" id="custom_block_name" class="form-control form-control-sm" placeholder="مثال: الفحص الإكلينيكي">
                            <button type="button" class="btn btn-sm btn-primary" onclick="createCustomBlock()">
                                <i class="ph-bold ph-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                {{-- Right Pane: Active Template --}}
                <div style="flex: 2; min-width: 300px; display: flex; flex-direction: column;">
                    <div style="background: var(--clr-primary-50); border: 2px dashed var(--clr-primary-300); border-radius: 12px; display: flex; flex-direction: column; flex: 1;">
                        <div style="padding: 16px; border-bottom: 2px dashed var(--clr-primary-200);">
                            <h4 style="font-size: 14px; font-weight: 700; color: var(--clr-primary-700); margin: 0; display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <i class="ph-bold ph-file-text"></i> الروشتة الحالية (Active Template)
                                </div>
                                <span class="badge badge-primary" id="active-count">0</span>
                            </h4>
                            <p class="text-sm text-muted m-0 mt-4">اسحب الأقسام هنا لترتيبها</p>
                        </div>
                        <div id="active-layout-list" style="padding: 16px; display: flex; flex-direction: column; gap: 10px; min-height: 250px; flex: 1;"
                             ondragover="dragOver(event)" ondrop="dropToActive(event)">
                            <!-- Populated via JS -->
                            <div id="empty-state-active" style="display: none; text-align: center; color: var(--clr-n-400); padding: 40px 20px;">
                                <i class="ph-bold ph-download-simple" style="font-size: 32px; opacity: 0.5;"></i>
                                <p class="mt-8 mb-0">لم يتم إضافة أي أقسام للروشتة</p>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" onclick="savePrescriptionLayout()" class="btn btn-primary mt-20" style="align-self: flex-end; padding: 0 32px; height: 44px; border-radius: 8px;">
                        <i class="ph-bold ph-floppy-disk" style="font-size: 18px;"></i>
                        <span style="font-size: 14px; font-weight: 600;">حفظ هيكل الروشتة</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- OTP Modal --}}
<div id="otpModal" class="modal">
    <div class="modal-content" style="max-width: 420px; text-align: center;">
        <div class="modal-header d-flex justify-between align-center mb-24">
            <h2 class="modal-title">{{ __('clinic.settings.verify_otp') }}</h2>
            <button class="modal-close" onclick="closeOtpModal()"><i class="ph-bold ph-x"></i></button>
        </div>
        <div class="modal-body">
            <i class="ph-fill ph-envelope-simple-open" style="font-size: 64px; color: var(--clr-primary-400); margin-bottom: 16px;"></i>
            <p class="mb-24 text-muted">{{ __('clinic.settings.otp_sent') }}</p>
            <form id="verifyOtpForm" onsubmit="verifyOtp(event)">
                <input type="hidden" id="otp_type" name="type">
                <div class="form-group">
                    <input type="text" id="otp_code" class="form-control text-center" placeholder="------" maxlength="6" required dir="ltr" style="letter-spacing: 10px; font-size: 22px; font-weight: 700;">
                </div>
                <button type="submit" class="btn btn-primary btn-lg mt-16" style="width: 100%;">{{ __('clinic.settings.verify_otp') }}</button>
            </form>
            <div id="otpError" class="text-danger mt-12 text-sm" style="display: none;"></div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<style>
.block-item {
    background: #fff;
    border: 1px solid var(--clr-n-300);
    padding: 12px 16px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: grab;
    transition: all 0.2s;
    user-select: none;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}
.block-item:active { cursor: grabbing; box-shadow: 0 4px 12px rgba(0,0,0,0.1); transform: scale(1.02); }
.block-item:hover { border-color: var(--clr-primary-400); }
.block-item.is-custom { border-inline-start: 4px solid var(--clr-primary-500); }
.block-item-content { display: flex; align-items: center; gap: 12px; }
.block-item-content i.icon { font-size: 18px; color: var(--clr-primary-500); }
.block-item-content .title { font-weight: 700; font-size: 13px; color: var(--clr-n-800); }
.block-actions { display: flex; gap: 4px; }
.block-actions button { padding: 4px; color: var(--clr-n-400); }
.block-actions button:hover { color: var(--clr-danger-500); background: var(--clr-danger-50); }
.drag-handle { color: var(--clr-n-400); cursor: grab; }
</style>
<script>
    const _i18n = {
        passwordsNoMatch: '{{ __('clinic.settings.passwords_no_match') }}',
        errorOccurred: '{{ __('clinic.settings.error_occurred') }}',
        serverError: '{{ __('clinic.settings.server_error') }}',
        connectionError: '{{ __('clinic.settings.connection_error') }}',
    };

    let currentActionType = '';

    function requestOtp(e, type) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        formData.append('type', type);
        formData.append('_token', '{{ csrf_token() }}');

        if (type === 'password_change') {
            if (formData.get('new_password') !== formData.get('new_password_confirmation')) {
                alert(_i18n.passwordsNoMatch);
                return;
            }
        }

        fetch('{{ route('clinic.settings.request-otp') }}', {
            method: 'POST', body: formData, headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                currentActionType = type;
                document.getElementById('otp_type').value = type;
                document.getElementById('otpModal').classList.add('active');
            } else {
                alert(data.message || _i18n.errorOccurred);
            }
        })
        .catch(() => alert(_i18n.serverError));
    }

    function verifyOtp(e) {
        e.preventDefault();
        const code = document.getElementById('otp_code').value;
        const errorDiv = document.getElementById('otpError');
        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('type', currentActionType);
        formData.append('code', code);

        fetch('{{ route('clinic.settings.verify-otp') }}', {
            method: 'POST', body: formData, headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') { alert(data.message); location.reload(); }
            else { errorDiv.textContent = data.message; errorDiv.style.display = 'block'; }
        })
        .catch(() => { errorDiv.textContent = _i18n.connectionError; errorDiv.style.display = 'block'; });
    }

    function closeOtpModal() {
        document.getElementById('otpModal').classList.remove('active');
        document.getElementById('otpError').style.display = 'none';
        document.getElementById('otp_code').value = '';
    }

    // ═══════════════ PRESCRIPTION LAYOUT BUILDER ═══════════════
    const allKnownBlocks = [
        { id: 'symptoms', title: 'History & Symptoms', icon: 'ph-file-text' },
        { id: 'history', title: 'Patient Medical History', icon: 'ph-clock-counter-clockwise' },
        { id: 'diagnosis', title: 'Diagnosis', icon: 'ph-stethoscope' },
        { id: 'investigations', title: 'Investigations', icon: 'ph-flask' },
        { id: 'medications', title: 'Medications', icon: 'ph-pill' },
        { id: 'notes', title: 'Private Notes', icon: 'ph-lock-key' }
    ];

    let savedSchema = @json($prescriptionSchema);
    let activeBlocks = [];
    let availableBlocks = [];

    function initBuilder() {
        // Find which blocks are active vs available
        activeBlocks = savedSchema.filter(b => b.enabled !== false).map(b => {
            const known = allKnownBlocks.find(k => k.id === b.id);
            return {
                id: b.id,
                title: b.title || (known ? known.title : 'Custom Block'),
                icon: known ? known.icon : 'ph-squares-four',
                custom: b.custom || false
            };
        });

        const activeIds = activeBlocks.map(b => b.id);
        availableBlocks = allKnownBlocks.filter(b => !activeIds.includes(b.id));

        renderBuilder();
    }

    function renderBlockHTML(block, isActiveList, index) {
        return `
            <div class="block-item ${block.custom ? 'is-custom' : ''}" draggable="true" 
                 ondragstart="dragStart(event, '${block.id}', ${isActiveList})"
                 ondragover="dragOverBlock(event)"
                 ondrop="dropOnBlock(event, '${block.id}', ${isActiveList}, ${index})">
                <div class="block-item-content">
                    <i class="ph-bold ph-dots-six-vertical drag-handle"></i>
                    <i class="ph-fill ${block.icon} icon"></i>
                    <span class="title">${block.title}</span>
                </div>
                <div class="block-actions">
                    ${isActiveList 
                        ? `<button type="button" class="btn-action" onclick="moveToAvailable('${block.id}')" title="إزالة"><i class="ph-bold ph-x"></i></button>`
                        : `<button type="button" class="btn-action" onclick="moveToActive('${block.id}')" title="إضافة للروشتة"><i class="ph-bold ph-plus"></i></button>`
                    }
                </div>
            </div>
        `;
    }

    function renderBuilder() {
        const availContainer = document.getElementById('available-blocks-list');
        const activeContainer = document.getElementById('active-layout-list');
        
        if (!availContainer || !activeContainer) return;

        availContainer.innerHTML = availableBlocks.map((b, i) => renderBlockHTML(b, false, i)).join('');
        
        if (activeBlocks.length === 0) {
            activeContainer.innerHTML = '<div id="empty-state-active" style="text-align: center; color: var(--clr-n-400); padding: 40px 20px;"><i class="ph-bold ph-download-simple" style="font-size: 32px; opacity: 0.5;"></i><p class="mt-8 mb-0">لم يتم إضافة أي أقسام للروشتة</p></div>';
        } else {
            activeContainer.innerHTML = activeBlocks.map((b, i) => renderBlockHTML(b, true, i)).join('');
        }

        document.getElementById('active-count').textContent = activeBlocks.length;
    }

    function moveToActive(id) {
        const idx = availableBlocks.findIndex(b => b.id === id);
        if (idx > -1) {
            activeBlocks.push(availableBlocks.splice(idx, 1)[0]);
            renderBuilder();
        }
    }

    function moveToAvailable(id) {
        const idx = activeBlocks.findIndex(b => b.id === id);
        if (idx > -1) {
            const block = activeBlocks.splice(idx, 1)[0];
            if (!block.custom) {
                availableBlocks.push(block);
            }
            renderBuilder();
        }
    }

    function createCustomBlock() {
        const input = document.getElementById('custom_block_name');
        const title = input.value.trim();
        if (!title) return;
        
        const newBlock = {
            id: 'custom_' + Date.now(),
            title: title,
            icon: 'ph-star',
            custom: true
        };
        
        activeBlocks.push(newBlock);
        input.value = '';
        renderBuilder();
    }

    // Drag and Drop Logic
    let dragData = null;

    function dragStart(e, id, isActiveList) {
        dragData = { id, isActiveList };
        e.dataTransfer.effectAllowed = 'move';
        // For Firefox compatibility
        if (e.dataTransfer.setData) e.dataTransfer.setData('text/plain', id);
        setTimeout(() => {
            e.target.style.opacity = '0.5';
        }, 0);
    }

    function dragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
    }

    function dragOverBlock(e) {
        e.preventDefault();
        e.stopPropagation();
        e.dataTransfer.dropEffect = 'move';
        
        // Add a visual indicator for drop position if needed
        const rect = e.currentTarget.getBoundingClientRect();
        const midpoint = rect.top + rect.height / 2;
        if (e.clientY < midpoint) {
            e.currentTarget.style.borderTop = '2px solid var(--clr-primary-500)';
            e.currentTarget.style.borderBottom = '';
        } else {
            e.currentTarget.style.borderBottom = '2px solid var(--clr-primary-500)';
            e.currentTarget.style.borderTop = '';
        }
    }

    function resetBorders() {
        document.querySelectorAll('.block-item').forEach(el => {
            el.style.borderTop = '';
            el.style.borderBottom = '';
            el.style.opacity = '1';
        });
    }

    document.addEventListener('dragend', resetBorders);

    function dropToAvailable(e) {
        e.preventDefault();
        resetBorders();
        if (!dragData) return;
        if (dragData.isActiveList) {
            moveToAvailable(dragData.id);
        }
    }

    function dropToActive(e) {
        e.preventDefault();
        resetBorders();
        if (!dragData) return;
        if (!dragData.isActiveList) {
            moveToActive(dragData.id);
        }
    }

    function dropOnBlock(e, targetId, targetIsActive, targetIndex) {
        e.preventDefault();
        e.stopPropagation();
        resetBorders();
        if (!dragData || dragData.id === targetId) return;

        // Determine drop position (before or after)
        const rect = e.currentTarget.getBoundingClientRect();
        const midpoint = rect.top + rect.height / 2;
        const insertAfter = e.clientY > midpoint;
        let finalIndex = insertAfter ? targetIndex + 1 : targetIndex;

        let sourceList = dragData.isActiveList ? activeBlocks : availableBlocks;
        let targetList = targetIsActive ? activeBlocks : availableBlocks;

        const sourceIndex = sourceList.findIndex(b => b.id === dragData.id);
        if (sourceIndex === -1) return;

        const blockToMove = sourceList[sourceIndex];

        // Custom blocks cannot go to available blocks
        if (blockToMove.custom && !targetIsActive) {
            moveToAvailable(blockToMove.id); // It will just delete it
            return;
        }

        // If moving within the same list
        if (dragData.isActiveList === targetIsActive) {
            if (sourceIndex < finalIndex) finalIndex--; // Adjust index because item is removed before insertion
            sourceList.splice(sourceIndex, 1);
            sourceList.splice(finalIndex, 0, blockToMove);
        } else {
            // Moving between lists
            sourceList.splice(sourceIndex, 1);
            targetList.splice(finalIndex, 0, blockToMove);
        }

        renderBuilder();
    }

    function savePrescriptionLayout() {
        // Map active blocks into schema format
        const finalSchema = activeBlocks.map(b => ({
            id: b.id,
            title: b.title,
            enabled: true,
            custom: b.custom
        }));

        fetch('{{ route("clinic.prescription-templates.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                name: 'Default Prescription Layout',
                schema: finalSchema
            })
        })
        .then(r => r.json())
        .then(data => {
            alert('تم حفظ قالب وهيكل الروشتة بنجاح!');
            location.reload();
        })
        .catch(() => alert('حدث خطأ أثناء حفظ القالب.'));
    }

    // Initialize layout builder
    document.addEventListener('DOMContentLoaded', initBuilder);

    function addDiagnosticQuestion() {
        const container = document.getElementById('diagnostic-questions-container');
        const row = document.createElement('div');
        row.className = 'form-group mb-12 d-flex gap-8 align-center diagnostic-q-row';
        row.innerHTML = `
            <input type="text" name="diagnostic_questions[]" class="form-control" placeholder="اكتب سؤال التشخيص هنا..." required>
            <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="this.closest('.diagnostic-q-row').remove()">
                <i class="ph-bold ph-trash"></i>
            </button>
        `;
        container.appendChild(row);
    }

    function addDoctorPhone() {
        const container = document.getElementById('doctor-phones-container');
        if (!container) return;
        const rows = container.querySelectorAll('.doctor-phone-row');
        if (rows.length >= 5) return;
        const div = document.createElement('div');
        div.className = 'd-flex gap-8 align-center doctor-phone-row';
        div.innerHTML = `<input type="text" name="clinic_phones[]" class="form-control" dir="ltr" placeholder="01xxxxxxxxx" style="flex:1;">
            <button type="button" class="btn btn-sm btn-ghost text-danger" onclick="removeDoctorPhone(this)" title="حذف الرقم">
                <i class="ph-bold ph-trash"></i>
            </button>`;
        container.appendChild(div);
        if (container.querySelectorAll('.doctor-phone-row').length >= 5) {
            const btn = document.getElementById('add-doctor-phone-btn');
            if (btn) btn.style.display = 'none';
        }
    }

    function removeDoctorPhone(btn) {
        const container = document.getElementById('doctor-phones-container');
        const rows = container.querySelectorAll('.doctor-phone-row');
        if (rows.length <= 1) {
            btn.closest('.doctor-phone-row').querySelector('input').value = '';
            return;
        }
        btn.closest('.doctor-phone-row').remove();
        const addBtn = document.getElementById('add-doctor-phone-btn');
        if (addBtn) addBtn.style.display = '';
    }

    // Branding color picker
    (function() {
        const picker  = document.getElementById('colorPicker');
        const hex     = document.getElementById('colorHex');
        const preview = document.getElementById('branding-preview');
        if (!picker) return;
        picker.addEventListener('input', function () {
            hex.textContent = this.value;
            preview.style.background = 'linear-gradient(90deg,' + this.value + ',' + this.value + 'cc)';
        });
    })();
</script>
@endpush
