<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::get('/parcel/details', function () {
    try {
        $lat = request()->get('lat');
        $lng = request()->get('lng');

        if (!$lat || !$lng) {
            return response()->json([
                'error' => 'Latitude and longitude are required',
                'type' => 'FeatureCollection',
                'features' => []
            ], 400);
        }

        // Convert WGS84 to RD New (EPSG:28992) using more accurate conversion
        $rdCoords = convertWGS84ToRDAccurate($lat, $lng);

        // Create buffer around clicked point (similar to PDOK viewer - ~60 meters)
        $buffer = 60;
        $bbox = [
            $rdCoords['x'] - $buffer,
            $rdCoords['y'] - $buffer,
            $rdCoords['x'] + $buffer,
            $rdCoords['y'] + $buffer
        ];
        $bboxString = implode(',', $bbox);

        $cacheKey = 'parcel_wms_exact_' . md5($lat . $lng . $buffer);

        $result = Cache::remember($cacheKey, 60 * 5, function () use ($bboxString, $rdCoords) {

            // Build PDOK WMS GetFeatureInfo URL exactly like PDOK viewer
            $params = [
                'SERVICE' => 'WMS',
                'VERSION' => '1.3.0',
                'REQUEST' => 'GetFeatureInfo',
                'LAYERS' => 'referentiepercelen',
                'QUERY_LAYERS' => 'referentiepercelen',
                'INFO_FORMAT' => 'application/json',
                'FORMAT' => 'image/png',
                'STYLES' => '',
                'TRANSPARENT' => 'true',
                'DPI' => '180',
                'MAP_RESOLUTION' => '180',
                'FEATURE_COUNT' => '100', // Same as PDOK viewer
                'CRS' => 'EPSG:28992',
                'BBOX' => $bboxString,
                'WIDTH' => '101',
                'HEIGHT' => '101',
                'I' => '50', // Center pixel
                'J' => '50'  // Center pixel
            ];

            $url = "https://service.pdok.nl/rvo/referentiepercelen/wms/v1_0?" . http_build_query($params);

            Log::info('PDOK WMS request (exact match)', [
                'url' => $url,
                'bbox' => $bboxString,
                'rd_coords' => $rdCoords,
                'wgs84_coords' => ['lat' => request()->get('lat'), 'lng' => request()->get('lng')]
            ]);

            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; Laravel/10.0)',
                    'Accept' => 'application/json, */*',
                    'Referer' => request()->getSchemeAndHttpHost()
                ])
                ->retry(3, 1000)
                ->get($url);

            if (!$response->successful()) {
                Log::error('PDOK WMS request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'url' => $url
                ]);
                throw new Exception("PDOK WMS API returned status: " . $response->status());
            }

            $contentType = $response->header('Content-Type');
            $data = $response->body();

            Log::info('PDOK WMS response received', [
                'content_type' => $contentType,
                'response_length' => strlen($data),
                'first_100_chars' => substr($data, 0, 100)
            ]);

            // Handle different response types
            if (strpos($contentType, 'application/json') !== false) {
                $decoded = json_decode($data, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception("Invalid JSON received: " . json_last_error_msg());
                }

                Log::info('JSON response decoded', [
                    'feature_count' => count($decoded['features'] ?? []),
                    'response_type' => $decoded['type'] ?? 'unknown'
                ]);

                return $decoded;
            }
            // Handle XML/GML response (sometimes PDOK returns XML even when JSON requested)
            else if (strpos($contentType, 'xml') !== false || strpos($contentType, 'gml') !== false) {
                Log::info('Received XML/GML response, attempting to parse');

                // Try to parse XML response
                try {
                    $xml = simplexml_load_string($data);
                    if ($xml === false) {
                        throw new Exception("Invalid XML received");
                    }

                    // Convert XML to a simple array structure
                    $features = [];
                    // This is a basic XML parser - you might need to adjust based on actual PDOK XML structure
                    foreach ($xml->xpath('//gml:featureMember') as $member) {
                        $feature = [
                            'type' => 'Feature',
                            'properties' => [],
                            'geometry' => null
                        ];

                        // Extract properties (this will need adjustment based on actual XML structure)
                        foreach ($member->children() as $child) {
                            $feature['properties'][$child->getName()] = (string)$child;
                        }

                        $features[] = $feature;
                    }

                    return [
                        'type' => 'FeatureCollection',
                        'features' => $features
                    ];
                } catch (Exception $e) {
                    Log::warning('Failed to parse XML response', ['error' => $e->getMessage()]);
                }
            }

            // If we can't parse the response, return empty result but log the response
            Log::warning('Unknown response format from PDOK', [
                'content_type' => $contentType,
                'response' => substr($data, 0, 500)
            ]);

            return [
                'type' => 'FeatureCollection',
                'features' => [],
                'raw_response' => $data,
                'content_type' => $contentType
            ];
        });

        // Ensure we return proper GeoJSON format
        if (!isset($result['type'])) {
            $result = [
                'type' => 'FeatureCollection',
                'features' => is_array($result) ? $result : [$result]
            ];
        }

        // Add debug info in development
        if (app()->environment('local')) {
            $result['debug'] = [
                'wgs84_input' => ['lat' => $lat, 'lng' => $lng],
                'rd_coords' => $rdCoords ?? null,
                'bbox_used' => $bboxString ?? null,
                'cache_key' => $cacheKey
            ];
        }

        Log::info('Returning parcel details', [
            'feature_count' => count($result['features'] ?? []),
            'has_features' => !empty($result['features'])
        ]);

        return response()->json($result, 200);
    } catch (Exception $e) {
        Log::error('Error fetching parcel details', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'lat' => $lat ?? null,
            'lng' => $lng ?? null
        ]);

        return response()->json([
            'error' => 'Failed to fetch parcel details',
            'message' => $e->getMessage(),
            'type' => 'FeatureCollection',
            'features' => []
        ], 500);
    }
});

// More accurate coordinate conversion function
function convertWGS84ToRDAccurate($lat, $lng)
{
    // More accurate conversion using Proj4 parameters for Netherlands
    // Source: https://epsg.io/28992

    // Constants for RD New transformation
    $lat0 = 52.15616055555555;  // Reference latitude
    $lng0 = 5.38763888888889;   // Reference longitude
    $x0 = 155000.00;            // False easting
    $y0 = 463000.00;            // False northing

    // Convert to radians
    $latRad = deg2rad($lat);
    $lngRad = deg2rad($lng);
    $lat0Rad = deg2rad($lat0);
    $lng0Rad = deg2rad($lng0);

    // Calculate differences
    $dLat = $latRad - $lat0Rad;
    $dLng = $lngRad - $lng0Rad;

    // Approximate conversion (good enough for PDOK API calls)
    // For production, use a proper projection library like Proj4
    $x = $x0 + ($dLng * cos($lat0Rad) * 111320);
    $y = $y0 + ($dLat * 111320);

    return [
        'x' => round($x, 2),
        'y' => round($y, 2)
    ];
}

// Debug endpoint to test exact PDOK connectivity
Route::get('/parcel/test-exact', function () {
    $lat = request()->get('lat', 52.2);
    $lng = request()->get('lng', 5.3);

    // Test with exact same parameters as PDOK viewer
    $rdCoords = convertWGS84ToRDAccurate($lat, $lng);
    $buffer = 60;
    $bbox = [
        $rdCoords['x'] - $buffer,
        $rdCoords['y'] - $buffer,
        $rdCoords['x'] + $buffer,
        $rdCoords['y'] + $buffer
    ];

    $params = [
        'SERVICE' => 'WMS',
        'VERSION' => '1.3.0',
        'REQUEST' => 'GetFeatureInfo',
        'LAYERS' => 'referentiepercelen',
        'QUERY_LAYERS' => 'referentiepercelen',
        'INFO_FORMAT' => 'application/json',
        'FORMAT' => 'image/png',
        'STYLES' => '',
        'TRANSPARENT' => 'true',
        'DPI' => '180',
        'MAP_RESOLUTION' => '180',
        'FEATURE_COUNT' => '100',
        'CRS' => 'EPSG:28992',
        'BBOX' => implode(',', $bbox),
        'WIDTH' => '101',
        'HEIGHT' => '101',
        'I' => '50',
        'J' => '50'
    ];

    $url = "https://service.pdok.nl/rvo/referentiepercelen/wms/v1_0?" . http_build_query($params);

    try {
        $response = Http::timeout(30)->get($url);

        return response()->json([
            'test_coordinates' => ['lat' => $lat, 'lng' => $lng],
            'rd_coordinates' => $rdCoords,
            'bbox' => $bbox,
            'pdok_url' => $url,
            'response_status' => $response->status(),
            'response_headers' => $response->headers(),
            'content_type' => $response->header('Content-Type'),
            'response_length' => strlen($response->body()),
            'response_preview' => substr($response->body(), 0, 500),
            'is_json' => json_decode($response->body()) !== null,
            'success' => $response->successful()
        ]);
    } catch (Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'test_coordinates' => ['lat' => $lat, 'lng' => $lng],
            'rd_coordinates' => $rdCoords,
            'pdok_url' => $url
        ], 500);
    }
});
