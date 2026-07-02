<?php

namespace App\Http\Controllers\Api\v1\Clinic;

use App\Http\Controllers\Controller;
use App\Models\core\SuggestionRule;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuggestionRuleController extends Controller
{
    use HttpResponses;

    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;
        if (! $doctor) {
            return $this->error('Doctor profile not found.', 403);
        }

        $rules = SuggestionRule::where('doctor_id', $doctor->id)->get();

        return $this->success($rules);
    }

    public function store(Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;
        if (! $doctor) {
            return $this->error('Doctor profile not found.', 403);
        }

        $request->validate([
            'trigger_type' => 'required|string',
            'trigger_value' => 'required|string',
            'suggestion_type' => 'required|string',
            'suggestion_data' => 'required|array',
        ]);

        $rule = SuggestionRule::updateOrCreate(
            [
                'doctor_id' => $doctor->id,
                'trigger_type' => $request->trigger_type,
                'trigger_value' => $request->trigger_value,
                'suggestion_type' => $request->suggestion_type,
            ],
            [
                'suggestion_data' => $request->suggestion_data,
            ]
        );

        return $this->success($rule, 'Rule saved successfully.', 201);
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $doctor = $request->user()?->doctor;
        if (! $doctor) {
            return $this->error('Doctor profile not found.', 403);
        }

        SuggestionRule::where('doctor_id', $doctor->id)->where('id', $id)->delete();

        return $this->success(null, 'Rule deleted.');
    }
}
