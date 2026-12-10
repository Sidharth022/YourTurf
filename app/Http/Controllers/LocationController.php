<?php

namespace App\Http\Controllers;

use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locations)
    {
    }

    public function states(): JsonResponse
    {
        return response()->json([
            'states' => $this->locations->getStates(),
            'provider' => config('services.location.provider', 'builtin'),
        ]);
    }

    public function cities(Request $request): JsonResponse
    {
        $state = trim((string) $request->query('state', ''));

        return response()->json([
            'state' => $state,
            'cities' => $this->locations->getCities($state),
        ]);
    }
}
