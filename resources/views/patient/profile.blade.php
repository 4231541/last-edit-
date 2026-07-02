@extends('layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'ملفي الشخصي' : 'My Profile')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ app()->getLocale() === 'ar' ? 'ملفي الشخصي' : 'My Profile' }}</h1>
        <p class="page-subtitle">{{ app()->getLocale() === 'ar' ? 'تحديث بياناتك الشخصية والطبية' : 'Update your personal and medical information' }}</p>
    </div>
</div>

<form action="{{ route('patient.profile.update') }}" method="POST">
    @csrf @method('PUT')

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start;">

        {{-- Personal Info Card --}}
        <div class="card" style="padding: 24px;">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0 0 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-user" style="color: var(--primary);"></i>
                {{ app()->getLocale() === 'ar' ? 'المعلومات الشخصية' : 'Personal Information' }}
            </h3>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الاسم الكامل' : 'Full Name' }} <span style="color:var(--danger)">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $user->name) }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'البريد الإلكتروني' : 'Email' }} <span style="color:var(--danger)">*</span></label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email', $user->email) }}" required>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'رقم الهاتف' : 'Phone' }}</label>
                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                       value="{{ old('phone', $patient?->phone) }}" dir="ltr">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'العنوان' : 'Address' }}</label>
                <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="2">{{ old('address', $patient?->address) }}</textarea>
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">{{ app()->getLocale() === 'ar' ? 'تاريخ الميلاد' : 'Date of Birth' }}</label>
                    <input type="date" name="date_of_birth" class="form-control @error('date_of_birth') is-invalid @enderror"
                           value="{{ old('date_of_birth', $patient?->birth_date?->format('Y-m-d')) }}">
                    @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الجنس' : 'Gender' }}</label>
                    <select name="gender" class="form-control @error('gender') is-invalid @enderror">
                        <option value="">— {{ app()->getLocale() === 'ar' ? 'اختر' : 'Select' }} —</option>
                        <option value="male"   {{ old('gender', $patient?->gender) === 'male'   ? 'selected' : '' }}>
                            {{ app()->getLocale() === 'ar' ? 'ذكر' : 'Male' }}
                        </option>
                        <option value="female" {{ old('gender', $patient?->gender) === 'female' ? 'selected' : '' }}>
                            {{ app()->getLocale() === 'ar' ? 'أنثى' : 'Female' }}
                        </option>
                    </select>
                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        {{-- Medical Info Card --}}
        <div class="card" style="padding: 24px;">
            <h3 style="font-size: 15px; font-weight: 700; margin: 0 0 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-heart-pulse" style="color: #ef4444;"></i>
                {{ app()->getLocale() === 'ar' ? 'المعلومات الطبية' : 'Medical Information' }}
            </h3>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'فصيلة الدم' : 'Blood Type' }}</label>
                <select name="blood_type" class="form-control @error('blood_type') is-invalid @enderror">
                    <option value="">— {{ app()->getLocale() === 'ar' ? 'اختر' : 'Select' }} —</option>
                    @foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt)
                        <option value="{{ $bt }}" {{ old('blood_type', $patient?->blood_type) === $bt ? 'selected' : '' }}>{{ $bt }}</option>
                    @endforeach
                </select>
                @error('blood_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الأمراض المزمنة' : 'Chronic Diseases' }}</label>
                <textarea name="chronic_diseases"
                          class="form-control @error('chronic_diseases') is-invalid @enderror"
                          rows="3"
                          placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: السكري، ضغط الدم...' : 'e.g. Diabetes, Hypertension...' }}">{{ old('chronic_diseases', $patient?->chronic_diseases) }}</textarea>
                @error('chronic_diseases')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الحساسية' : 'Allergies' }}</label>
                <textarea name="allergies"
                          class="form-control @error('allergies') is-invalid @enderror"
                          rows="3"
                          placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: البنسلين، اللاتكس...' : 'e.g. Penicillin, Latex...' }}">{{ old('allergies', $patient?->allergies) }}</textarea>
                @error('allergies')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            {{-- Read-only summary --}}
            @if($patient)
            <div style="background: var(--surface-secondary, #f8fafc); border-radius: var(--radius-md); padding: 14px; margin-top: 4px;">
                <div style="font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 10px; letter-spacing: .5px;">
                    {{ app()->getLocale() === 'ar' ? 'الملف الحالي' : 'Current Profile' }}
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 12px;">
                    <div><span style="color:var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'فصيلة الدم:' : 'Blood type:' }}</span> <strong>{{ $patient->blood_type ?? '—' }}</strong></div>
                    <div><span style="color:var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'الجنس:' : 'Gender:' }}</span> <strong>{{ $patient->gender ?? '—' }}</strong></div>
                    <div><span style="color:var(--text-muted);">{{ app()->getLocale() === 'ar' ? 'الميلاد:' : 'DOB:' }}</span> <strong>{{ $patient->birth_date?->format('d M Y') ?? '—' }}</strong></div>
                </div>
            </div>
            @endif
        </div>
    </div>

    <div style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 12px;">
        <a href="{{ route('patient.dashboard') }}" class="btn btn-outline">
            {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
        </a>
        <button type="submit" class="btn btn-primary">
            <i class="ph-bold ph-floppy-disk"></i>
            <span>{{ app()->getLocale() === 'ar' ? 'حفظ التغييرات' : 'Save Changes' }}</span>
        </button>
    </div>
</form>
@endsection
