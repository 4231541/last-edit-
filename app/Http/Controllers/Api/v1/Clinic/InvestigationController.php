<?php

namespace App\Http\Controllers\Api\v1\Clinic;

use App\Http\Controllers\Controller;
use App\Models\core\Investigation;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvestigationController extends Controller
{
    use HttpResponses;

    /**
     * GET /clinic/investigations
     * Return all available investigations, grouped by category for checkbox UI.
     */
    public function index(Request $request): JsonResponse
    {
        $investigations = Investigation::orderBy('category')->orderBy('name')->get();

        // Group by category if needed
        $grouped = $investigations->groupBy('category');

        return $this->success([
            'grouped' => $grouped,
            'list' => $investigations,
        ]);
    }
}
