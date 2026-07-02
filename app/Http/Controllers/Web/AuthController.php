<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\core\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function login()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $identifier = trim($credentials['email']);
        $user = $this->resolveUserByIdentifier($identifier);

        if (! $user || ! $user->password || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended('dashboard');
    }

    protected function resolveUserByIdentifier(string $identifier): ?User
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::whereRaw('LOWER(email) = ?', [strtolower($identifier)])->first();
        }

        return User::where('phone', $identifier)->first();
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function forgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function dashboard()
    {
        $role = auth()->user()->role;

        if ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($role === 'patient') {
            return redirect()->route('patient.dashboard');
        }

        return redirect()->route('clinic.dashboard');
    }

    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:30', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => User::ROLE_PATIENT,
        ]);

        $this->linkUserToPatients($user);

        Auth::login($user);

        return redirect()->intended('dashboard');
    }

    public function redirectToGoogle()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors([
                'email' => app()->getLocale() === 'ar'
                    ? 'تسجيل الدخول عبر Google غير مفعّل. أضف بيانات GOOGLE_CLIENT_ID و GOOGLE_CLIENT_SECRET في ملف .env'
                    : 'Google login is not configured. Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to your .env file.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors(['email' => __('auth.failed')]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
            $email = strtolower((string) $googleUser->getEmail());

            $user = User::where('google_id', $googleUser->getId())->first()
                ?? User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user) {
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'email' => $email,
                ]);
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?: 'Google User',
                    'email' => $email,
                    'google_id' => $googleUser->getId(),
                    'password' => null,
                    'role' => User::ROLE_PATIENT,
                ]);
            }

            $this->linkUserToPatients($user);

            Auth::login($user);
            request()->session()->regenerate();

            return redirect()->intended('dashboard');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors([
                'email' => app()->getLocale() === 'ar'
                    ? 'فشل تسجيل الدخول عبر Google. تأكد من إعدادات OAuth.'
                    : 'Google sign-in failed. Please check OAuth settings.',
            ]);
        }
    }

    protected function linkUserToPatients(User $user)
    {
        if ($user->phone) {
            Patient::withoutGlobalScopes()
                ->where('phone', $user->phone)
                ->update(['user_id' => $user->id]);
        }

        if ($user->email) {
            Patient::withoutGlobalScopes()
                ->where('email', $user->email)
                ->update(['user_id' => $user->id]);
        }
    }
}
