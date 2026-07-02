<?php

namespace App\Http\Controllers\Api\v1\Clinic;

use App\Http\Controllers\Controller;
use App\Models\core\FavoriteInvestigation;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteInvestigationController extends Controller
{
    use HttpResponses;

    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;
        if (! $doctor) {
            return $this->error('Doctor profile not found.', 403);
        }

        $favorites = FavoriteInvestigation::where('doctor_id', $doctor->id)
            ->orderBy('name')
            ->get();

        return $this->success($favorites);
    }

    public function toggleFavorite(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;
        if (! $doctor) {
            return $this->error('Doctor profile not found.', 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $favorite = FavoriteInvestigation::where('doctor_id', $doctor->id)
            ->where('name', $request->name)
            ->first();

        if ($favorite) {
            $favorite->delete();

            return $this->success(null, 'Removed from favorites.');
        } else {
            $newFav = FavoriteInvestigation::create([
                'doctor_id' => $doctor->id,
                'name' => $request->name,
                'type' => $request->type,
                'notes' => $request->notes,
            ]);

            return $this->success($newFav, 'Added to favorites.', 201);
        }
    }
}
