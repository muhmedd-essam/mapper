<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AddressMapperService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key');
        $this->model = config('services.groq.model', 'llama-3.3-70b-versatile');
        $this->baseUrl = 'https://api.groq.com/openai/v1/chat/completions';
    }

    /**
     * Map an address to the most likely area from a predefined list
     *
     * @param string $address The user-written delivery address
     * @param array $areas Array of areas with 'id' and 'name' keys
     * @return string|null The matched area name or null if uncertain
     */
    public function mapAddress(string $address, array $areas): ?string
    {
        // Extract just the area names for the prompt
        $areaNames = array_column($areas, 'name');
        $areasText = implode(', ', $areaNames);

        $prompt = "Address: {$address}\nAreas: {$areasText}\n\nWhich area matches? Reply with ONLY the exact area name from the list, or null if unsure.";

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post($this->baseUrl, [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You match delivery addresses to areas. Reply with ONLY the exact area name or null. No explanations.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.1,
                'max_tokens' => 50,
            ]);

            if ($response->successful()) {
                $content = trim($response->json('choices.0.message.content') ?? '');
                
                // Clean up the response
                $content = trim($content, '"\'` ');
                
                // Check if it's null or empty
                if (empty($content) || strtolower($content) === 'null') {
                    return null;
                }

                // Verify the area exists in our list
                if (in_array($content, $areaNames)) {
                    return $content;
                }

                // Try case-insensitive match
                foreach ($areaNames as $areaName) {
                    if (strtolower($content) === strtolower($areaName)) {
                        return $areaName;
                    }
                }

                Log::warning('AddressMapper: AI returned unknown area', ['response' => $content]);
                return null;
            }

            Log::error('AddressMapper: API request failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return null;

        } catch (\Exception $e) {
            Log::error('AddressMapper: Exception occurred', [
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
