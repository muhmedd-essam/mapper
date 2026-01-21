<?php

namespace App\Services\Pipeline;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiReasoningService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct()
    {
        $this->apiKey = 'AIzaSyDXBDaQI3VEC2VBYNqffLZrfgGdTcliX6A';
        $this->model = 'gemini-2.5-flash-lite';
    }

    /**
     * Use AI to map OSM location to client areas
     */
    public function reason(array $osmData, array $areas, string $cleanAddress): ?array
    {
        Log::info('=== LAYER 3: AI REASONING START ===');
        
        $areaNames = array_column($areas, 'name');
        $areasText = implode(', ', $areaNames);

        $district = $osmData['district'] ?? 'unknown';
        $city = $osmData['city'] ?? 'unknown';
        $confidence = $osmData['confidence'] ?? 'unknown';

        Log::info('[AI] OSM Data received:');
        Log::info('[AI]   District: ' . $district);
        Log::info('[AI]   City: ' . $city);
        Log::info('[AI]   OSM Confidence: ' . $confidence);
        Log::info('[AI] Client areas: ' . $areasText);
        
        $prompt = $this->getSystemPrompt() . "\n\n" . $this->buildPrompt($district, $city, $confidence, $areasText, $cleanAddress);
        Log::info('[AI] Calling Gemini API with model: ' . $this->model);

        try {
            $url = $this->baseUrl . $this->model . ':generateContent?key=' . $this->apiKey;
            
            $response = Http::timeout(15)->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'maxOutputTokens' => 500,
                ]
            ]);

            if ($response->successful()) {
                $content = $response->json('candidates.0.content.parts.0.text') ?? '';
                $content = trim($content);
                Log::info('[AI] Raw response: ' . $content);
                
                $result = $this->parseAiResponse($content, $areaNames);

                if ($result && !empty($result['ranked_matches'])) {
                    Log::info('[AI] Parsed matches:');
                    foreach ($result['ranked_matches'] as $i => $match) {
                        Log::info('[AI]   ' . ($i+1) . '. ' . $match['area'] . ' - ' . $match['reason']);
                    }
                } else {
                    Log::warning('[AI] No valid matches found');
                }
                
                Log::info('=== LAYER 3: AI REASONING END ===');
                return $result;
            }

            Log::error('[AI] API FAILED - Status: ' . $response->status() . ' Body: ' . $response->body());
            Log::info('=== LAYER 3: AI REASONING END (FAILED) ===');
            return null;

        } catch (\Exception $e) {
            Log::error('[AI] ERROR: ' . $e->getMessage());
            Log::info('=== LAYER 3: AI REASONING END (ERROR) ===');
            return null;
        }
    }

    /**
     * Get system prompt for AI
     */
    private function getSystemPrompt(): string
    {
        return <<<PROMPT
أنت خبير في جغرافيا مصر. مهمتك هي ربط الموقع الحقيقي بقائمة المناطق المتاحة.

قواعد صارمة:
1. اختر فقط من القائمة المعطاة
2. لا تختار منطقة إلا لو أنت متأكد 100%
3. لو المنطقة الحقيقية موجودة في القائمة بالظبط → اخترها
4. لو المنطقة الحقيقية مش موجودة ومفيش منطقة قريبة جداً → ارجع فاضي
5. لا تختار منطقة عشوائية أو وسط البلد كـ default
6. لو مش متأكد → ارجع ranked_matches فاضي []

❌ ممنوع: اختيار Downtown أو أي منطقة كـ "fallback"
❌ ممنوع: التخمين لو مش متأكد
✅ مطلوب: الدقة أهم من الرد

صيغة الرد (JSON فقط):
{
  "ranked_matches": [
    {"area": "اسم المنطقة بالظبط من القائمة", "reason": "سبب قصير"}
  ]
}

لو مفيش match مناسب:
{"ranked_matches": []}
PROMPT;
    }

    /**
     * Build the user prompt
     */
    private function buildPrompt(string $district, string $city, string $confidence, string $areas, string $address): string
    {
        return <<<PROMPT
بيانات الموقع من OSM:
- الحي/المنطقة: {$district}
- المدينة: {$city}

العنوان الأصلي: {$address}

قائمة المناطق المتاحة: {$areas}

هل في منطقة من القائمة تطابق الموقع؟ لو مفيش تطابق واضح، ارجع فاضي.
PROMPT;
    }

    /**
     * Parse AI response and validate areas
     */
    private function parseAiResponse(string $content, array $validAreas): ?array
    {
        // Try to extract JSON from response
        $content = trim($content);
        
        // Handle markdown code blocks
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $content, $matches)) {
            $content = $matches[1];
        }
        
        // Try to find JSON object in the response (AI sometimes adds text around it)
        if (preg_match('/\{[\s\S]*"ranked_matches"[\s\S]*\}/', $content, $matches)) {
            $content = $matches[0];
        }

        $decoded = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AI returned invalid JSON', ['content' => $content]);
            return null;
        }

        if (!isset($decoded['ranked_matches']) || !is_array($decoded['ranked_matches'])) {
            return null;
        }

        // Filter to only valid areas
        $validMatches = [];
        foreach ($decoded['ranked_matches'] as $match) {
            if (isset($match['area']) && in_array($match['area'], $validAreas)) {
                $validMatches[] = [
                    'area' => $match['area'],
                    'reason' => $match['reason'] ?? 'No reason provided'
                ];
            }
        }

        return [
            'ranked_matches' => $validMatches
        ];
    }
}
