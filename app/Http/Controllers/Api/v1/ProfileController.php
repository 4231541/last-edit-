<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\core\Patient;
use App\Models\User;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    use HttpResponses;

    /**
     * GET /api/profile
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isPatient()) {
            return $this->showPatientProfile($user);
        }

        $doctor = $user->doctor;

        return $this->success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'clinic_id' => $user->clinic_id,
            ],
            'doctor' => $doctor ? [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'arabic_name' => $doctor->arabic_name,
                'email' => $doctor->email,
                'phone' => $doctor->phone,
                'specialty' => $doctor->specialty,
                'gender' => $doctor->gender,
                'experience_years' => $doctor->experience_years,
                'qualification' => $doctor->qualification,
                'bio' => $doctor->bio,
                'price' => (float) $doctor->price,
                'followup_price' => (float) $doctor->followup_price,
                'photo' => $doctor->photo_path
                    ? asset('storage/'.$doctor->photo_path)
                    : null,
                'governorate' => $doctor->governorate,
                'city' => $doctor->city,
                'address' => $doctor->address,
            ] : null,
        ]);
    }

    /**
     * PUT /api/profile
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isPatient()) {
            return $this->updatePatientProfile($request, $user);
        }

        $doctor = $user->doctor;

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'specialty' => 'sometimes|string|max:100',
            'phone' => 'sometimes|string|max:30',
            'bio' => 'sometimes|nullable|string',
            'qualification' => 'sometimes|nullable|string|max:255',
            'experience_years' => 'sometimes|nullable|integer|min:0',
            'governorate' => 'sometimes|nullable|string|max:100',
            'city' => 'sometimes|nullable|string|max:100',
            'address' => 'sometimes|nullable|string',
        ]);

        $userFields = array_filter([
            'name' => $validated['name'] ?? null,
            'email' => $validated['email'] ?? null,
        ]);
        if ($userFields) {
            $user->update($userFields);
        }

        if ($doctor) {
            $doctorFields = array_intersect_key($validated, array_flip([
                'specialty', 'phone', 'bio', 'qualification',
                'experience_years', 'governorate', 'city', 'address',
            ]));
            if ($doctorFields) {
                $doctor->update($doctorFields);
            }
        }

        return $this->success(null, 'Profile updated successfully.');
    }

    /**
     * POST /api/profile/photo
     */
    public function updatePhoto(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;

        if (! $doctor) {
            return $this->error('Doctor profile not found.', 403);
        }

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($doctor->photo_path) {
            Storage::disk('public')->delete($doctor->photo_path);
        }

        $path = $request->file('photo')->store('doctors/photos', 'public');
        $doctor->update(['photo_path' => $path]);

        return $this->success([
            'photo' => asset('storage/'.$path),
        ], 'Photo updated.');
    }

    /**
     * PUT /api/profile/password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return $this->error('Current password is incorrect.', 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return $this->success(null, 'Password changed successfully.');
    }

    // ── Patient-specific helpers ──────────────────────────────────────────────

    private function showPatientProfile(User $user): JsonResponse
    {
        $patient = $user->patient;

        // Same top-level structure as the doctor response so Flutter ProfileModel.fromJson works unchanged
        return $this->success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'clinic_id' => null,
            ],
            'patient' => $patient ? [
                'id' => $patient->id,
                'name' => $patient->full_name ?? $user->name,
                'phone' => $patient->phone,
                'email' => $patient->email ?? $user->email,
                'blood_type' => $patient->blood_type,
                'date_of_birth' => $patient->birth_date?->toDateString(),
                'gender' => $patient->gender,
                'address' => $patient->address,
                'chronic_diseases' => $patient->chronic_diseases,
                'allergies' => $patient->allergies,
            ] : null,
            'doctor' => null,
        ]);
    }

    private function updatePatientProfile(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'blood_type' => 'sometimes|nullable|string|max:10',
            'date_of_birth' => 'sometimes|nullable|date',
            'gender' => 'sometimes|nullable|in:male,female',
            'chronic_diseases' => 'sometimes|nullable|string',
            'allergies' => 'sometimes|nullable|string',
            'phone' => 'sometimes|nullable|string|max:30',
            'address' => 'sometimes|nullable|string',
        ]);

        // Update user record
        $userFields = array_filter([
            'name' => $validated['name'] ?? null,
            'email' => $validated['email'] ?? null,
        ]);
        if ($userFields) {
            $user->update($userFields);
        }

        // Update or create linked patient record
        $patientFields = array_filter([
            'blood_type' => $validated['blood_type'] ?? null,
            'birth_date' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'chronic_diseases' => $validated['chronic_diseases'] ?? null,
            'allergies' => $validated['allergies'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ], fn ($v) => $v !== null);

        if ($patientFields) {
            // Use updateOrCreate so a record is auto-created on first profile update
            Patient::withoutGlobalScopes()->updateOrCreate(
                ['user_id' => $user->id],
                array_merge($patientFields, [
                    'full_name' => $validated['name'] ?? $user->name,
                    'email' => $validated['email'] ?? $user->email,
                ])
            );
        }

        return $this->success(null, 'Profile updated successfully.');
    }
}
