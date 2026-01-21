<?php

namespace App\Http\Controllers;

use App\Services\Pipeline\AddressParsingService;
use App\Services\Pipeline\GeolocationService;
use App\Services\Pipeline\AiReasoningService;
use App\Services\Pipeline\ValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AreaResolverController extends Controller
{
    private AddressParsingService $parser;
    private GeolocationService $geolocator;
    private AiReasoningService $aiReasoner;
    private ValidationService $validator;

    public function __construct(
        AddressParsingService $parser,
        GeolocationService $geolocator,
        AiReasoningService $aiReasoner,
        ValidationService $validator
    ) {
        $this->parser = $parser;
        $this->geolocator = $geolocator;
        $this->aiReasoner = $aiReasoner;
        $this->validator = $validator;
    }

    /**
     * Resolve address to area using 4-layer pipeline
     */
    public function resolve(Request $request): JsonResponse
    {
        $startTime = microtime(true);

        $inputValidator = Validator::make($request->all(), [
            'address' => 'required|string|min:5',
            'areas' => 'required|array|min:1',
            'areas.*.name' => 'required|string',
        ]);

        if ($inputValidator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid input',
                'errors' => $inputValidator->errors()
            ], 422);
        }

        $address = $request->input('address');
        $areas = $request->input('areas');

        Log::info('');
        Log::info('╔══════════════════════════════════════════════════════════════╗');
        Log::info('║                    PIPELINE START                            ║');
        Log::info('╚══════════════════════════════════════════════════════════════╝');
        Log::info('Input: ' . $address);

        // ============================================
        // LAYER 1: AI ADDRESS PARSING
        // ============================================
        $parsedAddress = $this->parser->parse($address);

        // ============================================
        // LAYER 2: GEOLOCATION (OSM - STRUCTURED)
        // ============================================
        $osmData = null;
        if ($parsedAddress) {
            $osmData = $this->geolocator->locateStructured($parsedAddress);
        }

        // ============================================
        // LAYER 3: AI REASONING (MAP TO CLIENT AREAS)
        // ============================================
        Log::info('=== LAYER 3: AI AREA MAPPING START ===');
        $aiResult = null;
        
        if ($osmData) {
            $aiResult = $this->aiReasoner->reason($osmData, $areas, $address);
        } else {
            Log::warning('[MAP] No OSM data, using parsed address');
            if ($parsedAddress) {
                $aiResult = $this->aiReasoner->reason(
                    ['district' => $parsedAddress['district'], 'city' => $parsedAddress['city'], 'confidence' => 'ai_only'],
                    $areas,
                    $address
                );
            }
        }

        // Get top match from AI
        $topMatch = $aiResult['ranked_matches'][0] ?? null;
        $matchedArea = $topMatch['area'] ?? null;
        
        $executionTime = round((microtime(true) - $startTime) * 1000);

        // Build response
        $response = [
            'status' => $matchedArea ? 'matched' : 'unmapped',
            'area' => $matchedArea,
            'reason' => $topMatch['reason'] ?? null,
            'debug' => [
                'execution_time_ms' => $executionTime,
                'parsed' => $parsedAddress,
                'osm' => $osmData ? [
                    'district' => $osmData['district'] ?? null,
                    'city' => $osmData['city'] ?? null,
                    'confidence' => $osmData['confidence'] ?? null,
                    'source' => $osmData['source'] ?? null,
                ] : null,
                'ai_matches' => $aiResult['ranked_matches'] ?? []
            ]
        ];

        Log::info('╔══════════════════════════════════════════════════════════════╗');
        Log::info('║                    PIPELINE END                              ║');
        Log::info('╚══════════════════════════════════════════════════════════════╝');
        Log::info('Result: ' . $response['status'] . ' -> ' . ($matchedArea ?? 'N/A'));
        Log::info('');

        return response()->json($response);
    }

    /**
     * Batch resolve multiple addresses
     */
    public function resolveBatch(Request $request): JsonResponse
    {
        $inputValidator = Validator::make($request->all(), [
            'addresses' => 'required|array|min:1|max:50',
            'addresses.*' => 'required|string|min:5',
            'areas' => 'required|array|min:1',
            'areas.*.name' => 'required|string',
        ]);

        if ($inputValidator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $inputValidator->errors()
            ], 422);
        }

        $addresses = $request->input('addresses');
        $areas = $request->input('areas');

        $results = [];
        foreach ($addresses as $address) {
            $subRequest = new Request([
                'address' => $address,
                'areas' => $areas
            ]);
            
            $response = $this->resolve($subRequest);
            $data = json_decode($response->getContent(), true);
            
            $results[] = [
                'address' => $address,
                'result' => $data
            ];
        }

        return response()->json(['results' => $results]);
    }
}


