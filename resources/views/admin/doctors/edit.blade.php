@extends('layouts.app')

@section('title', 'تعديل بيانات الطبيب')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">تعديل بيانات الطبيب</h1>
        <p class="page-subtitle">{{ $doctor->display_name }}</p>
    </div>
    <a href="{{ route('admin.doctors.index') }}" class="btn btn-ghost">
        <i class="ph-bold ph-arrow-right"></i>
        <span>العودة للأطباء</span>
    </a>
</div>

@if($errors->any())
<div class="alert alert-danger mb-24">
    <ul class="mb-0">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">البيانات الأساسية</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.doctors.update', $doctor) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid">

                {{-- Name fields --}}
                <div class="form-group">
                    <label class="form-label">الاسم بالإنجليزية <span class="req">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $doctor->name) }}" required placeholder="Dr. Mohamed Ahmed" dir="ltr">
                    @error('name')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label">الاسم بالعربية</label>
                    <input type="text" name="arabic_name" class="form-control @error('arabic_name') is-invalid @enderror"
                           value="{{ old('arabic_name', $doctor->arabic_name) }}" placeholder="د. محمد أحمد" dir="rtl">
                    <small class="text-muted">يُعرض عند تفعيل اللغة العربية</small>
                    @error('arabic_name')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Contact --}}
                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني <span class="req">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $doctor->email) }}" required>
                    @error('email')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label">كلمة المرور الجديدة</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                           placeholder="اتركه فارغاً للإبقاء على الحالية" autocomplete="new-password">
                    @error('password')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label">رقم الهاتف <span class="req">*</span></label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', $doctor->phone) }}" required>
                    @error('phone')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Clinic --}}
                <div class="form-group">
                    <label class="form-label">العيادة <span class="req">*</span></label>
                    <select name="clinic_id" class="form-control @error('clinic_id') is-invalid @enderror" required>
                        <option value="">اختر العيادة...</option>
                        @foreach($clinics as $clinic)
                            <option value="{{ $clinic->id }}"
                                {{ old('clinic_id', $doctor->clinics->first()?->id) == $clinic->id ? 'selected' : '' }}>
                                {{ $clinic->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('clinic_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Specialty & Gender --}}
                <div class="form-group">
                    <label class="form-label">التخصص <span class="req">*</span></label>
                    <select name="specialty" class="form-control @error('specialty') is-invalid @enderror" required>
                        <option value="">اختر التخصص...</option>
                        @foreach($specialties as $specialty)
                            <option value="{{ $specialty }}"
                                {{ old('specialty', $doctor->specialty) == $specialty ? 'selected' : '' }}>
                                {{ $specialty }}
                            </option>
                        @endforeach
                    </select>
                    @error('specialty')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label">النوع <span class="req">*</span></label>
                    <select name="gender" class="form-control @error('gender') is-invalid @enderror" required>
                        <option value="male"   {{ old('gender', $doctor->gender) == 'male'   ? 'selected' : '' }}>ذكر</option>
                        <option value="female" {{ old('gender', $doctor->gender) == 'female' ? 'selected' : '' }}>أنثى</option>
                    </select>
                    @error('gender')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Prices --}}
                <div class="form-group">
                    <label class="form-label">سعر الكشف <span class="req">*</span></label>
                    <input type="number" step="0.01" name="price" class="form-control @error('price') is-invalid @enderror"
                           value="{{ old('price', $doctor->price) }}" required min="0">
                    @error('price')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label">سعر المتابعة</label>
                    <input type="number" step="0.01" name="followup_price" class="form-control @error('followup_price') is-invalid @enderror"
                           value="{{ old('followup_price', $doctor->followup_price) }}" min="0">
                    @error('followup_price')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Experience --}}
                <div class="form-group">
                    <label class="form-label">سنوات الخبرة</label>
                    <input type="number" name="experience_years" class="form-control @error('experience_years') is-invalid @enderror"
                           value="{{ old('experience_years', $doctor->experience_years) }}" min="0" max="80">
                    @error('experience_years')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Status --}}
                <div class="form-group">
                    <label class="form-label">الحالة <span class="req">*</span></label>
                    <select name="status" class="form-control @error('status') is-invalid @enderror" required>
                        <option value="active"   {{ old('status', $doctor->status) == 'active'   ? 'selected' : '' }}>نشط</option>
                        <option value="inactive" {{ old('status', $doctor->status) == 'inactive' ? 'selected' : '' }}>متوقف</option>
                    </select>
                    @error('status')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Qualification (full width) --}}
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label class="form-label">المؤهل العلمي</label>
                    <input type="text" name="qualification" class="form-control @error('qualification') is-invalid @enderror"
                           value="{{ old('qualification', $doctor->qualification) }}" placeholder="مثال: بكالوريوس طب وجراحة، زمالة...">
                    @error('qualification')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Bio (full width) --}}
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label class="form-label">نبذة تعريفية</label>
                    <textarea name="bio" class="form-control @error('bio') is-invalid @enderror"
                              rows="3" placeholder="نبذة مختصرة عن الطبيب تظهر في صفحة الحجز...">{{ old('bio', $doctor->bio) }}</textarea>
                    @error('bio')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                {{-- Photo --}}
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label class="form-label">الصورة الشخصية</label>
                    @if($doctor->photo_path)
                    <div class="mb-12 d-flex align-center gap-12">
                        <img src="{{ asset('storage/' . $doctor->photo_path) }}"
                             alt="{{ $doctor->display_name }}"
                             style="width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-color);">
                        <span class="text-muted" style="font-size: 13px;">الصورة الحالية — ارفع صورة جديدة لاستبدالها</span>
                    </div>
                    @endif
                    <input type="file" name="photo" class="form-control @error('photo') is-invalid @enderror" accept="image/*">
                    @error('photo')<span class="form-error">{{ $message }}</span>@enderror
                </div>

            </div>

            <div class="d-flex justify-content-end gap-12 mt-24">
                <a href="{{ route('admin.doctors.index') }}" class="btn btn-ghost btn-lg">إلغاء</a>
                <button type="submit" class="btn btn-primary btn-lg px-40">
                    <i class="ph-bold ph-check"></i>
                    <span>حفظ التعديلات</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
