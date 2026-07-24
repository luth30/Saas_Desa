<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MapMarkerController extends Controller
{
    public function __construct(
        private readonly MapService $mapService,
    ) {}

    /**
     * Return markers as JSON for the current tenant.
     *
     * Supports optional ?category= query parameter for filtering.
     * Returns markers with id, name, description, category, latitude,
     * longitude, icon, color, and metadata per Requirement 5.4.
     * Also returns geographic bounds per Requirement 5.5.
     */
    public function index(Request $request): JsonResponse
    {
        $tenant = currentTenant();

        if ($tenant === null) {
            return response()->json(['markers' => [], 'bounds' => null]);
        }

        $category = $request->query('category');
        $category = is_string($category) && $category !== '' ? $category : null;

        $markers = $this->mapService->getMarkers($tenant, $category);

        // Calculate bounds from the returned markers (Requirement 5.5)
        $bounds = null;
        if ($markers->isNotEmpty()) {
            $bounds = [
                'min_lat' => (float) $markers->min('latitude'),
                'max_lat' => (float) $markers->max('latitude'),
                'min_lng' => (float) $markers->min('longitude'),
                'max_lng' => (float) $markers->max('longitude'),
            ];
        }

        return response()->json([
            'markers' => $markers->map(function ($marker) {
                return [
                    'id' => $marker->id,
                    'name' => $marker->name,
                    'description' => $marker->description,
                    'category' => $marker->category,
                    'latitude' => (float) $marker->latitude,
                    'longitude' => (float) $marker->longitude,
                    'icon' => $marker->icon,
                    'color' => $marker->color,
                    'metadata' => $marker->metadata,
                ];
            })->values(),
            'bounds' => $bounds,
        ]);
    }
}
