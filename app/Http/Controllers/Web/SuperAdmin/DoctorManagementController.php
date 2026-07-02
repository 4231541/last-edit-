<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\core\Clinic;
use App\Models\core\Doctor;
use App\Models\User;
use App\Services\SpecialtyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DoctorManagementController extends Controller
{
    public function index()
    {
        $doctors = Doctor::query()
            ->with(['user:id,name,email,role', 'clinics:id,name'])
            ->latest()
            ->paginate(12);

        return view('admin.doctors.index', compact('doctors'));
    }

    public function create()
    {
        $clinics = Clinic::query()->latest()->get(['id', 'name']);
        $specialties = array_values(SpecialtyService::getReverseMap());

        return view('admin.doctors.create', compact('clinics', 'specialties'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'arabic_name' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:30',
            'password' => 'required|string|min:8',
            'clinic_id' => 'required|exists:clinics,id',
            'gender' => ['required', Rule::in(['male', 'female'])],
            'specialty' => 'required|string|max:255',
            'experience_years' => 'nullable|integer|min:0|max:80',
            'price' => 'required|numeric|min:0',
            'photo' => 'nullable|image|max:2048',
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('doctors', 'public')
            : null;

        DB::transaction(function () use ($validated, $photoPath) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'doctor',
            ]);

            $doctor = Doctor::create([
                'user_id' => $user->id,
                'name' => $validated['name'],
                'arabic_name' => $validated['arabic_name'] ?? null,
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'specialty' => $validated['specialty'],
                'gender' => $validated['gender'],
                'experience_years' => $validated['experience_years'] ?? 0,
                'price' => $validated['price'],
                'status' => 'active',
                'photo_path' => $photoPath,
            ]);

            $doctor->clinics()->attach($validated['clinic_id'], ['role' => 'doctor']);
        });

        return redirect()->route('admin.doctors.index')->with('success', 'تم إنشاء الطبيب وربطه بالعيادة بنجاح.');
    }

    public function edit(Doctor $doctor)
    {
        $doctor->load('clinics');
        $clinics = Clinic::query()->latest()->get(['id', 'name']);
        $specialties = array_values(SpecialtyService::getReverseMap());

        return view('admin.doctors.edit', compact('doctor', 'clinics', 'specialties'));
    }

    public function update(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'arabic_name' => 'nullable|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($doctor->user_id)],
            'phone' => 'required|string|max:30',
            'password' => 'nullable|string|min:8',
            'clinic_id' => 'required|exists:clinics,id',
            'gender' => ['required', Rule::in(['male', 'female'])],
            'specialty' => 'required|string|max:255',
            'experience_years' => 'nullable|integer|min:0|max:80',
            'price' => 'required|numeric|min:0',
            'followup_price' => 'nullable|numeric|min:0',
            'qualification' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'photo' => 'nullable|image|max:2048',
        ]);

        DB::transaction(function () use ($request, $validated, $doctor) {
            // Update linked user
            $userUpdate = ['name' => $validated['name'], 'email' => $validated['email']];
            if (! empty($validated['password'])) {
                $userUpdate['password'] = Hash::make($validated['password']);
            }
            $doctor->user->update($userUpdate);

            // Handle photo replacement
            if ($request->hasFile('photo')) {
                if ($doctor->photo_path) {
                    Storage::disk('public')->delete($doctor->photo_path);
                }
                $validated['photo_path'] = $request->file('photo')->store('doctors', 'public');
            }
            unset($validated['photo'], $validated['password'], $validated['clinic_id']);

            $doctor->update($validated);

            // Re-sync clinic — preserve existing admin role if present, default to 'doctor'
            $clinicId = $request->input('clinic_id');
            $existingRole = $doctor->clinics()->where('clinics.id', $clinicId)->value('role') ?? 'doctor';
            $doctor->clinics()->sync([$clinicId => ['role' => $existingRole]]);
        });

        return redirect()->route('admin.doctors.index')->with('success', 'تم تحديث بيانات الطبيب بنجاح.');
    }

    public function destroy(Doctor $doctor)
    {
        $doctor->user->delete(); // This should cascade if set up, or handle manually
        $doctor->delete();

        return redirect()->route('admin.doctors.index')->with('success', 'تم حذف الطبيب.');
    }
}
