<?php

namespace App\Http\Controllers\Web\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Clinic\Concerns\ResolvesClinic;
use App\Models\core\DoctorService;
use App\Models\core\OtpVerification;
use App\Models\core\PrescriptionTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    use ResolvesClinic;

    public function index(): View
    {
        $user = auth()->user();
        $clinic = $this->resolveClinic();

        $doctorId = $user->doctor?->id;
        $template = PrescriptionTemplate::where('doctor_id', $doctorId)
            ->whereNotNull('schema')
            ->first();

        $prescriptionSchema = $template ? $template->schema : [
            ['id' => 'patient_info', 'title' => 'Patient Info', 'enabled' => true, 'custom' => false],
            ['id' => 'symptoms', 'title' => 'History & Symptoms', 'enabled' => true, 'custom' => false],
            ['id' => 'vitals', 'title' => 'Vital Signs', 'enabled' => true, 'custom' => false],
            ['id' => 'diagnosis', 'title' => 'Diagnosis', 'enabled' => true, 'custom' => false],
            ['id' => 'investigations', 'title' => 'Investigations', 'enabled' => true, 'custom' => false],
            ['id' => 'medications', 'title' => 'Medications', 'enabled' => true, 'custom' => false],
            ['id' => 'notes', 'title' => 'Notes', 'enabled' => true, 'custom' => false],
        ];

        return view('clinic.settings.index', compact('user', 'clinic', 'prescriptionSchema'));
    }

    public function requestOtp(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'type' => 'required|in:email_change,password_change',
            'new_email' => 'required_if:type,email_change|email|unique:users,email',
            'new_password' => 'required_if:type,password_change|min:8|confirmed',
        ]);

        $code = strtoupper(Str::random(6));

        $payload = [];
        if ($request->type === 'email_change') {
            $payload['email'] = $request->new_email;
        } elseif ($request->type === 'password_change') {
            $payload['password'] = Hash::make($request->new_password);
        }

        OtpVerification::create([
            'user_id' => $user->id,
            'code' => $code,
            'type' => $request->type,
            'payload' => $payload,
            'expires_at' => now()->addMinutes(10),
        ]);

        // Mocking email sending
        Log::info("OTP for {$user->email} is: {$code}");

        return response()->json([
            'status' => 'success',
            'message' => 'OTP sent to your email.',
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'code' => 'required|string',
            'type' => 'required|in:email_change,password_change',
        ]);

        $otp = OtpVerification::where('user_id', $user->id)
            ->where('code', $request->code)
            ->where('type', $request->type)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $otp) {
            return response()->json(['status' => 'error', 'message' => 'Invalid or expired OTP.'], 400);
        }

        $otp->update(['verified_at' => now()]);

        if ($otp->type === 'email_change') {
            $user->update(['email' => $otp->payload['email']]);
            $message = 'Email updated successfully.';
        } elseif ($otp->type === 'password_change') {
            $user->update(['password' => $otp->payload['password']]);
            $message = 'Password updated successfully.';
        }

        return response()->json(['status' => 'success', 'message' => $message]);
    }

    public function updateLocale(Request $request)
    {
        $request->validate([
            'locale' => 'required|in:en,ar',
        ]);

        Session::put('locale', $request->locale);

        return redirect()->back()->with('success', __('clinic.settings.save_preferences'));
    }

    public function updatePrices(Request $request)
    {
        $user = auth()->user();
        if (! $user->doctor) {
            return redirect()->back()->with('error', 'Doctor profile not found.');
        }

        $validated = $request->validate([
            'price' => 'nullable|numeric|min:0',
            'followup_price' => 'nullable|numeric|min:0',
        ]);

        $user->doctor->update($validated);

        return redirect()->back()->with('success', 'Prices updated successfully.');
    }

    public function storeService(Request $request)
    {
        $user = auth()->user();
        if (! $user->doctor) {
            return redirect()->back()->with('error', 'Doctor profile not found.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
        ]);

        $user->doctor->services()->create([
            'clinic_id' => $this->resolveClinic()->id,
            'name' => $validated['name'],
            'price' => $validated['price'],
        ]);

        return redirect()->back()->with('success', 'Service added successfully.');
    }

    public function updateBranding(Request $request)
    {
        $request->validate([
            'primary_color' => 'nullable|regex:/^#[0-9a-fA-F]{6}$/',
            'clinic_phones' => 'nullable|array|max:5',
            'clinic_phones.*' => 'nullable|string|max:30',
            'clinic_address' => 'nullable|string|max:255',
            'clinic_logo' => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
        ]);

        $clinic = $this->resolveClinic();

        $data = [];

        if ($request->filled('primary_color')) {
            $data['primary_color'] = $request->primary_color;
        }

        if ($request->filled('clinic_address')) {
            $data['address'] = $request->clinic_address;
        }

        // Save phones as JSON array; keep legacy `phone` synced to first entry
        $phones = collect($request->input('clinic_phones', []))
            ->map(fn ($p) => trim($p))
            ->filter()
            ->values()
            ->all();

        $data['phones'] = $phones ?: null;
        $data['phone'] = $phones[0] ?? $clinic->phone;

        if ($request->hasFile('clinic_logo')) {
            if ($clinic->logo) {
                Storage::disk('public')->delete($clinic->logo);
            }
            $data['logo'] = $request->file('clinic_logo')->store('branding', 'public');
        }

        if ($data) {
            $clinic->update($data);
        }

        return redirect()->back()->with('success', 'تم حفظ بيانات العيادة بنجاح.');
    }

    public function updateClinicPhones(Request $request)
    {
        $user = auth()->user();
        if (! $user->doctor) {
            return redirect()->back()->with('error', 'Doctor profile not found.');
        }

        $request->validate([
            'clinic_phones' => 'nullable|array|max:5',
            'clinic_phones.*' => 'nullable|string|max:30',
            'clinic_address' => 'nullable|string|max:255',
        ]);

        $phones = collect($request->input('clinic_phones', []))
            ->map(fn ($p) => trim($p))
            ->filter()
            ->values()
            ->all();

        $user->doctor->update([
            'clinic_phones' => $phones ?: null,
            'address' => trim($request->input('clinic_address') ?? ''),
        ]);

        return redirect()->back()->with('success', 'تم حفظ بيانات العيادة بنجاح.');
    }

    public function updatePhoto(Request $request)
    {
        $user = auth()->user();
        if (! $user->doctor) {
            return redirect()->back()->with('error', 'Doctor profile not found.');
        }

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($user->doctor->photo_path) {
            Storage::disk('public')->delete($user->doctor->photo_path);
        }

        $path = $request->file('photo')->store('doctors/photos', 'public');
        $user->doctor->update(['photo_path' => $path]);

        return redirect()->back()->with('success', __('clinic.settings.photo_saved'));
    }

    public function destroyService(DoctorService $service)
    {
        $user = auth()->user();
        if (! $user->doctor || $service->doctor_id !== $user->doctor->id) {
            abort(403);
        }

        $service->delete();

        return redirect()->back()->with('success', 'Service removed successfully.');
    }

    public function updatePublicProfile(Request $request)
    {
        $user = auth()->user();
        if (! $user->doctor) {
            return redirect()->back()->with('error', 'Doctor profile not found.');
        }

        $validated = $request->validate([
            'bio' => 'nullable|string',
            'qualification' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0',
            'gallery_images.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $doctor = $user->doctor;

        $gallery = $doctor->gallery_images ?? [];

        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $path = $file->store('doctors/gallery', 'public');
                $gallery[] = $path;
            }
        }

        // Handle deletions
        if ($request->filled('delete_gallery_images')) {
            $toDelete = $request->input('delete_gallery_images');
            foreach ($toDelete as $idx) {
                if (isset($gallery[$idx])) {
                    Storage::disk('public')->delete($gallery[$idx]);
                    unset($gallery[$idx]);
                }
            }
            $gallery = array_values($gallery); // Re-index array
        }

        $doctor->update([
            'bio' => $validated['bio'],
            'qualification' => $validated['qualification'],
            'experience_years' => $validated['experience_years'],
            'gallery_images' => $gallery,
        ]);

        return redirect()->back()->with('success', 'تم تحديث الملف العام بنجاح.');
    }

    public function updateDiagnosticTemplate(Request $request)
    {
        $user = auth()->user();
        if (! $user->doctor) {
            return redirect()->back()->with('error', 'Doctor profile not found.');
        }

        $validated = $request->validate([
            'diagnostic_questions' => 'nullable|array',
            'diagnostic_questions.*' => 'required|string|max:255',
        ]);

        $questions = array_values(array_filter($validated['diagnostic_questions'] ?? []));

        $user->doctor->update([
            'diagnostic_template' => $questions,
        ]);

        return redirect()->back()->with('success', 'تم حفظ قالب التشخيص بنجاح.');
    }
}
