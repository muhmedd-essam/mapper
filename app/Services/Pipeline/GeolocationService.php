<?php

namespace App\Services\Pipeline;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeolocationService
{
    private string $nominatimUrl = 'https://nominatim.openstreetmap.org/search';
    private float $timeout = 3;

    /**
     * Get geolocation data using structured address components
     *
     * @param array $parsedAddress Array with street, district, city keys
     * @return array|null
     */
    public function locateStructured(array $parsedAddress): ?array
    {
        Log::info('=== LAYER 3: GEOLOCATION (STRUCTURED) START ===');
        
        $street = $parsedAddress['street'] ?? null;
        $district = $parsedAddress['district'] ?? null;
        $city = $parsedAddress['city'] ?? null;

        Log::info('[OSM] Structured query:');
        Log::info('[OSM]   Street: ' . ($street ?? 'N/A'));
        Log::info('[OSM]   District: ' . ($district ?? 'N/A'));
        Log::info('[OSM]   City: ' . ($city ?? 'N/A'));

        // Build free-text query with all components
        $queryParts = [];
        if ($street) {
            $queryParts[] = $street;
        }
        if ($district) {
            $queryParts[] = $district;
        }
        if ($city) {
            $queryParts[] = $city;
        }
        $queryParts[] = 'Egypt';

        // Build query parameters
        $params = [
            'format' => 'json',
            'addressdetails' => 1,
            'limit' => 1,
            'countrycodes' => 'eg',
            'q' => implode(', ', $queryParts),
        ];

        // Build cache key
        // $cacheKey = 'osm_struct_' . md5(json_encode($params));
        
        // if (Cache::has($cacheKey)) {
        //     Log::info('[OSM] Cache HIT');
        //     return Cache::get($cacheKey);
        // }

        Log::info('[OSM] Calling Nominatim API...');
        Log::info('[OSM] URL: ' . $this->nominatimUrl . '?' . http_build_query($params));

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'User-Agent' => 'AddressMapper/1.0 (POC)',
                    'Accept-Language' => 'en,ar'
                ])
                ->get($this->nominatimUrl, $params);

            if ($response->successful() && !empty($response->json())) {
                $data = $response->json()[0];
                Log::info('[OSM] Response: ' . ($data['display_name'] ?? 'N/A'));
                
                $result = $this->parseOsmResponse($data);
                
                // Use AI-parsed district if OSM didn't find one
                if (!$result['district'] && $district) {
                    $result['district'] = $district;
                    $result['district_source'] = 'ai_parsed';
                }

                // Cache::put($cacheKey, $result, 86400);

                Log::info('[OSM] Parsed:');
                Log::info('[OSM]   District: ' . ($result['district'] ?? 'NOT FOUND'));
                Log::info('[OSM]   City: ' . ($result['city'] ?? 'NOT FOUND'));
                Log::info('[OSM]   Confidence: ' . $result['confidence']);
                Log::info('=== LAYER 3: GEOLOCATION END ===');

                return $result;
            }

            // Fallback: try with just district + city as free text
            if ($district || $city) {
                Log::info('[OSM] Structured query failed, trying fallback...');
                return $this->locateFallback($district, $city);
            }

            Log::warning('[OSM] No results');
            Log::info('=== LAYER 3: GEOLOCATION END (NO RESULT) ===');
            return null;

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('[OSM] TIMEOUT');
            
            // Return AI-parsed data as fallback
            if ($district || $city) {
                return [
                    'district' => $district,
                    'city' => $city,
                    'confidence' => 'ai_only',
                    'source' => 'ai_parsed'
                ];
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('[OSM] ERROR: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fallback: search with free text query
     */
    private function locateFallback(?string $district, ?string $city): ?array
    {
        $query = trim(($district ?? '') . ', ' . ($city ?? '') . ', Egypt', ', ');
        
        Log::info('[OSM] Fallback query: ' . $query);

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'User-Agent' => 'AddressMapper/1.0 (POC)',
                    'Accept-Language' => 'en,ar'
                ])
                ->get($this->nominatimUrl, [
                    'q' => $query,
                    'format' => 'json',
                    'addressdetails' => 1,
                    'limit' => 1,
                    'countrycodes' => 'eg'
                ]);

            if ($response->successful() && !empty($response->json())) {
                $data = $response->json()[0];
                Log::info('[OSM] Fallback response: ' . ($data['display_name'] ?? 'N/A'));
                
                $result = $this->parseOsmResponse($data);
                Log::info('=== LAYER 3: GEOLOCATION END (FALLBACK) ===');
                return $result;
            }

            // Last resort: return just the AI-parsed data
            Log::warning('[OSM] Fallback failed, using AI data only');
            Log::info('=== LAYER 3: GEOLOCATION END (AI ONLY) ===');
            
            return [
                'district' => $district,
                'city' => $city,
                'confidence' => 'ai_only',
                'source' => 'ai_parsed'
            ];

        } catch (\Exception $e) {
            return [
                'district' => $district,
                'city' => $city,
                'confidence' => 'ai_only',
                'source' => 'ai_parsed'
            ];
        }
    }

    /**
     * Parse OSM Nominatim response
     */
    private function parseOsmResponse(array $data): array
    {
        $addressDetails = $data['address'] ?? [];

        $district = $addressDetails['suburb'] 
            ?? $addressDetails['neighbourhood'] 
            ?? $addressDetails['district']
            ?? $addressDetails['city_district']
            ?? $addressDetails['quarter']
            ?? null;

        $city = $addressDetails['city'] 
            ?? $addressDetails['town'] 
            ?? $addressDetails['municipality']
            ?? $addressDetails['state']
            ?? null;

        $confidence = $this->determineConfidence($data, $addressDetails);

        return [
            'district' => $district,
            'city' => $city,
            'country' => $addressDetails['country'] ?? null,
            'lat' => $data['lat'] ?? null,
            'lon' => $data['lon'] ?? null,
            'display_name' => $data['display_name'] ?? null,
            'confidence' => $confidence,
            'osm_type' => $data['type'] ?? null,
            'source' => 'osm'
        ];
    }

    private function determineConfidence(array $data, array $addressDetails): string
    {
        $type = $data['type'] ?? '';

        if (in_array($type, ['street', 'road', 'residential', 'primary', 'secondary'])) {
            return 'street';
        }
        if (isset($addressDetails['road']) || isset($addressDetails['street'])) {
            return 'street';
        }
        if (isset($addressDetails['suburb']) || isset($addressDetails['neighbourhood'])) {
            return 'district';
        }
        return 'city';
    }
}

