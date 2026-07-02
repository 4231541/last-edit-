<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ app()->getLocale() === 'en' ? 'Register' : 'إنشاء حساب' }} | {{ App\Models\Setting::get('system_name', 'ClinicOne') }}</title>
    <link rel="stylesheet" href="{{ asset('css/saas.css') }}">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--clr-primary-900), var(--clr-primary-800));
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 480px;
            background: var(--surface);
            border-radius: var(--r-xl);
            box-shadow: var(--sh-xl);
            padding: 40px;
            position: relative;
            overflow: hidden;
        }
        .login-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 5px;
            background: linear-gradient(90deg, var(--clr-accent-400), var(--clr-primary-400));
        }
        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .login-logo {
            width: 60px; height: 60px;
            background: linear-gradient(135deg, var(--clr-accent-400), var(--clr-primary-400));
            border-radius: var(--r-lg);
            display: flex; align-items: center; justify-content: center;
            font-size: 32px; color: #fff;
            margin: 0 auto 16px;
            box-shadow: 0 8px 20px rgba(30,191,171,0.3);
        }
        .login-title {
            font-size: 24px; font-weight: 700; color: var(--clr-n-900);
            margin-bottom: 8px;
        }
        .login-subtitle { font-size: 14px; color: var(--clr-n-400); }
        
        .lang-switch-login {
            position: absolute;
            top: 20px;
            inset-inline-end: 20px;
        }
        @media (max-width: 480px) {
            .login-card { padding: 30px 20px; }
        }
    </style>
</head>
<body>
    <div class="lang-switch-login">
        <a href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="btn btn-ghost btn-sm" style="background: rgba(255,255,255,0.1); color: #fff;">
            {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
        </a>
    </div>

    <div class="login-card">
        <div class="login-header">
            <div class="login-logo">
                <i class="ph-fill ph-first-aid-kit"></i>
            </div>
            <h1 class="login-title">{{ app()->getLocale() === 'en' ? 'Create an Account' : 'إنشاء حساب جديد' }}</h1>
            <p class="login-subtitle">{{ app()->getLocale() === 'en' ? 'Join our smart medical platform' : 'انضم لمنظومتنا الطبية الذكية' }}</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger mb-24">
                <i class="ph-bold ph-warning-circle"></i>
                <ul class="mb-0 px-16">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf
            
            <div class="form-group mb-16">
                <label class="form-label">{{ app()->getLocale() === 'en' ? 'Full Name' : 'الاسم بالكامل' }}</label>
                <div class="input-wrap">
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="{{ app()->getLocale() === 'en' ? 'John Doe' : 'أحمد محمد' }}" required autofocus>
                    <i class="ph-bold ph-user input-icon"></i>
                </div>
            </div>

            <div class="form-group mb-16">
                <label class="form-label">{{ __('auth.login.email') }}</label>
                <div class="input-wrap">
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="name@example.com" required>
                    <i class="ph-bold ph-envelope input-icon"></i>
                </div>
            </div>

            <div class="form-group mb-16">
                <label class="form-label">{{ app()->getLocale() === 'en' ? 'Phone Number' : 'رقم الهاتف' }}</label>
                <div class="input-wrap">
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="01xxxxxxxxx" required>
                    <i class="ph-bold ph-phone input-icon"></i>
                </div>
            </div>

            <div class="form-group mb-16">
                <label class="form-label mb-0">{{ __('auth.login.password') }}</label>
                <div class="input-wrap">
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    <i class="ph-bold ph-lock-simple input-icon"></i>
                </div>
            </div>

            <div class="form-group mb-24">
                <label class="form-label mb-0">{{ app()->getLocale() === 'en' ? 'Confirm Password' : 'تأكيد كلمة المرور' }}</label>
                <div class="input-wrap">
                    <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required>
                    <i class="ph-bold ph-lock-key input-icon"></i>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 mb-16">
                <span>{{ app()->getLocale() === 'en' ? 'Register' : 'إنشاء الحساب' }}</span>
                <i class="ph-bold ph-arrow-left" style="{{ app()->getLocale() === 'en' ? 'transform: rotate(180deg);' : '' }}"></i>
            </button>

            <div class="text-center mb-16" style="color: var(--clr-n-400); font-size: 14px;">
                {{ app()->getLocale() === 'en' ? 'Or register with' : 'أو سجل بواسطة' }}
            </div>

            <a href="{{ route('auth.google') }}" class="btn btn-outline btn-lg w-100 mb-24" style="display:flex; justify-content:center; gap:8px;">
                <svg viewBox="0 0 24 24" width="24" height="24" xmlns="http://www.w3.org/2000/svg"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/><path d="M1 1h22v22H1z" fill="none"/></svg>
                <span>Google</span>
            </a>

            <div class="text-center text-sm">
                <span style="color: var(--clr-n-500);">{{ app()->getLocale() === 'en' ? 'Already have an account?' : 'لديك حساب بالفعل؟' }}</span>
                <a href="{{ route('login') }}" class="fw-600" style="color: var(--clr-primary-600);">{{ app()->getLocale() === 'en' ? 'Login' : 'تسجيل الدخول' }}</a>
            </div>
        </form>
    </div>
</body>
</html>
