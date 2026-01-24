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
- استخراج العنوان إلى:
  street (اسم الشارع فقط)
  district (اسم الحي / المنطقة)
  city (اسم المدينة)

قواعد حاسمة:
- ❗ إذا لم يكن اسم الحي / المنطقة (district) مذكورًا صراحة في العنوان، 
  يجب الرد بـ null فقط (بدون JSON، بدون أي نص آخر).
- ❗ لا تستنتج ولا تخمّن district تحت أي ظرف.
- ❗ كلمات عامة مثل:
  Cairo, Greater Cairo, Giza
  ليست districts.

في حالة وجود district صريح:
- احذف الأرقام، الشقة، الدور، العمارة، الأوصاف المكانية، وأسماء الشركات.
- أخرج النتيجة بالعربي.
- الرد يكون JSON فقط.

أمثلة:

"71 Tomanbai, Floor 8 house 15, Cairo"
→ null

"38 ibrahim salem street, Greater Cairo"
→ null

"9 el khalil, lebanon square, El Mohandeseen, Giza"
→ {"street": "الخليل", "district": "المهندسين", "city": "الجيزة"}

"عمارات صقر قريش - شيراتون 111، القاهرة"
→ {"street": "صقر قريش", "district": "شيراتون", "city": "القاهرة"}

ممنوع أي شرح أو نص إضافي.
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
        
        // Handle "null" response (when AI returns null for missing district)
        if (strtolower($content) === 'null') {
            Log::info('[PARSE] AI returned null - no explicit district found');
            return null;
        }
        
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
