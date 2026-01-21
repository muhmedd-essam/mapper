<?php

namespace App\Services\Pipeline;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AddressParsingService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl = 'https://api.groq.com/openai/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key');
        $this->model = config('services.groq.model', 'llama-3.3-70b-versatile');
    }

    /**
     * Parse address into structured components using AI
     *
     * @param string $address
     * @return array|null
     */
    public function parse(string $address): ?array
    {
        Log::info('=== LAYER 2: AI ADDRESS PARSING START ===');
        Log::info('[PARSE] Input: ' . $address);

        $prompt = $this->buildPrompt($address);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(10)->post($this->baseUrl, [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt()
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.1,
                'max_tokens' => 200,
            ]);

            if ($response->successful()) {
                $content = trim($response->json('choices.0.message.content') ?? '');
                Log::info('[PARSE] AI Response: ' . $content);
                
                $parsed = $this->parseResponse($content);
                
                if ($parsed) {
                    Log::info('[PARSE] Extracted:');
                    Log::info('[PARSE]   Street: ' . ($parsed['street'] ?? 'N/A'));
                    Log::info('[PARSE]   District: ' . ($parsed['district'] ?? 'N/A'));
                    Log::info('[PARSE]   City: ' . ($parsed['city'] ?? 'N/A'));
                    Log::info('=== LAYER 2: AI ADDRESS PARSING END ===');
                    return $parsed;
                }
            }

            Log::warning('[PARSE] Failed to parse address');
            Log::info('=== LAYER 2: AI ADDRESS PARSING END (FAILED) ===');
            return null;

        } catch (\Exception $e) {
            Log::error('[PARSE] Error: ' . $e->getMessage());
            Log::info('=== LAYER 2: AI ADDRESS PARSING END (ERROR) ===');
            return null;
        }
    }

    private function getSystemPrompt(): string
    {
        return <<<PROMPT
أنت خبير في تحليل العناوين المصرية والعربية لـ OpenStreetMap.

المطلوب:
1. street = اسم الشارع فقط (بدون أرقام، بدون شقة، بدون دور، بدون عمارة)
2. district = اسم المنطقة/الحي
3. city = اسم المدينة

يجب حذف:
❌ الأرقام (111، 5، 18، 71)
❌ شقة، الدور، عمارة، برج، apartment، floor، building
❌ أمام، بجوار، خلف، near، beside
❌ أسماء الشركات

اخرج النتيجة بالعربي:

أمثلة:
"عمارات صقر قريش - شيراتون 111، الدور الرابع شقة 18، Cairo"
→ {"street": "صقر قريش", "district": "شيراتون", "city": "القاهرة"}

"71 Tomanbai, Floor 8 house 15, Cairo"
→ {"street": "طومان باي", "city": "القاهرة"}

"9 el khalil, lebanon square, El Mohandeseen, Giza"
→ {"street": "الخليل", "district": "المهندسين", "city": "الجيزة"}

"شارع ممدوح الفرنساوي متفرع من عثمان محرم الطالبية الهرم 3، الجيزة"
→ {"street": "ممدوح الفرنساوي", "district": "الهرم", "city": "الجيزة"}

"38 ibrahim salem street, Greater Cairo"
→ {"street": "ابراهيم سالم", "city": "القاهرة"}

رد بـ JSON فقط. بدون شرح.
PROMPT;
    }

    private function buildPrompt(string $address): string
    {
        return "Parse this address into components:\n\n{$address}";
    }

    private function parseResponse(string $content): ?array
    {
        // Clean markdown if present
        $content = trim($content);
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $content, $matches)) {
            $content = $matches[1];
        }

        $decoded = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        // Validate we have at least one useful field
        if (empty($decoded['street']) && empty($decoded['district']) && empty($decoded['city'])) {
            return null;
        }

        return [
            'street' => $decoded['street'] ?? null,
            'district' => $decoded['district'] ?? null,
            'city' => $decoded['city'] ?? null,
        ];
    }
}
