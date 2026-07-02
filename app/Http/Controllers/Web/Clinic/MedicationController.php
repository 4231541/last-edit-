<?php

namespace App\Http\Controllers\Web\Clinic;

use App\Http\Controllers\Controller;
use App\Models\core\Doctor;
use App\Models\core\FavoriteMedication;
use App\Models\core\Medication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicationController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $search = trim($request->get('search', ''));

        if ($search === '') {
            return response()->json([]);
        }

        $doctor = $this->resolveDoctor($request);
        $favoriteIds = [];

        if ($doctor) {
            $favoriteIds = FavoriteMedication::where('doctor_id', $doctor->id)
                ->pluck('medication_id')
                ->all();
        }

        $medications = Medication::where('name', 'like', "%{$search}%")
            ->limit(30)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'is_favorite' => in_array($m->id, $favoriteIds),
                'is_mine' => $doctor ? $m->created_by === $doctor->id : false,
            ])
            ->sortByDesc(fn ($m) => ($m['is_favorite'] ? 2 : 0) + ($m['is_mine'] ? 1 : 0))
            ->values();

        return response()->json($medications);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:255']);

        $doctor = $this->resolveDoctor($request);

        if (! $doctor) {
            return response()->json(['message' => 'Doctor profile required'], 403);
        }

        $medication = Medication::firstOrCreate(
            ['name' => trim($request->name)],
            ['created_by' => $doctor->id]
        );

        return response()->json([
            'id' => $medication->id,
            'name' => $medication->name,
            'is_favorite' => false,
            'is_mine' => $medication->created_by === $doctor->id,
        ]);
    }

    public function toggleFavorite(Medication $medication, Request $request): JsonResponse
    {
        $doctor = $this->resolveDoctor($request);

        if (! $doctor) {
            return response()->json(['message' => 'Doctor profile required'], 403);
        }

        $existing = FavoriteMedication::where('doctor_id', $doctor->id)
            ->where('medication_id', $medication->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['is_favorite' => false]);
        }

        FavoriteMedication::create([
            'doctor_id' => $doctor->id,
            'medication_id' => $medication->id,
        ]);

        return response()->json(['is_favorite' => true]);
    }

    private function resolveDoctor(Request $request): ?Doctor
    {
        if ($doctor = auth()->user()?->doctor) {
            return $doctor;
        }

        $doctorId = $request->integer('doctor_id');

        if (! $doctorId) {
            return null;
        }

        $user = auth()->user();
        $clinicId = $user?->clinic_id
            ?? $user?->doctor?->clinics()->value('clinics.id');

        if (! $clinicId) {
            return null;
        }

        return Doctor::query()
            ->where('id', $doctorId)
            ->whereHas('clinics', fn ($query) => $query->where('clinics.id', $clinicId))
            ->first();
    }
}
