<?php

namespace App\Services\Pipeline;

use Illuminate\Support\Facades\Log;

class SanitizationService
{
    /**
     * Noise patterns to remove from addresses
     */
    private array $noisePatterns = [
        // Arabic noise words
        '/\bشقة\s*\d*/u',
        '/\bالشقة\s*\d*/u',
        '/\bالدور\s*\w*/u',
        '/\bدور\s*\w*/u',
        '/\bطابق\s*\w*/u',
        '/\bرقم\s*\d*/u',
        '/\bأمام\b/u',
        '/\bامام\b/u',
        '/\bخلف\b/u',
        '/\bبجوار\b/u',
        '/\bجوار\b/u',
        '/\bقرب\b/u',
        '/\bبالقرب من\b/u',
        '/\bعمارة\s*\d*/u',
        '/\bعماره\s*\d*/u',
        '/\bبرج\s*\w*/u',
        '/\bفيلا\s*\d*/u',
        '/\bمنزل\s*\d*/u',
        '/\bبيت\s*\d*/u',
        '/\bعمارات\s*\d*/u',

        // English noise words
        '/\bapartment\s*\d*/i',
        '/\bapt\.?\s*\d*/i',
        '/\bfloor\s*\d*/i',
        '/\bbuilding\s*\d*/i',
        '/\bhouse\s*\d*/i',
        '/\bnear\b/i',
        '/\bbeside\b/i',
        '/\bbehind\b/i',
        '/\bin front of\b/i',
        // Phone numbers
        '/\b0\d{10,11}\b/',
        '/\+\d{10,14}/',
        // Apartment/unit numbers at end
        '/،?\s*\d+\s*$/u',
    ];

    /**
     * Arabic character normalization map
     */
    private array $arabicNormalization = [
        'أ' => 'ا',
        'إ' => 'ا',
        'آ' => 'ا',
        'ى' => 'ي',
        'ة' => 'ه',
        'ؤ' => 'و',
        'ئ' => 'ي',
    ];

    /**
     * Sanitize an address
     *
     * @param string $address
     * @return array
     */
    public function sanitize(string $address): array
    {
        Log::info('=== LAYER 1: SANITIZATION START ===');
        Log::info('[SANITIZE] Input address: ' . $address);
        
        $removedTokens = [];
        $cleanAddress = $address;

        // Extract and remove noise patterns
        Log::info('[SANITIZE] Removing noise patterns...');
        foreach ($this->noisePatterns as $pattern) {
            preg_match_all($pattern, $cleanAddress, $matches);
            if (!empty($matches[0])) {
                foreach ($matches[0] as $match) {
                    $trimmed = trim($match);
                    if (!empty($trimmed)) {
                        $removedTokens[] = $trimmed;
                        Log::info('[SANITIZE] Removed token: "' . $trimmed . '"');
                    }
                }
                $cleanAddress = preg_replace($pattern, ' ', $cleanAddress);
            }
        }

        // Normalize Arabic characters
        Log::info('[SANITIZE] Normalizing Arabic characters...');
        $cleanAddress = $this->normalizeArabic($cleanAddress);

        // Lowercase English text (preserve Arabic)
        Log::info('[SANITIZE] Lowercasing English...');
        $cleanAddress = $this->lowercaseEnglish($cleanAddress);

        // Clean up extra spaces and punctuation
        $cleanAddress = preg_replace('/\s+/', ' ', $cleanAddress);
        $cleanAddress = preg_replace('/[،,]+\s*[،,]+/', '،', $cleanAddress);
        $cleanAddress = trim($cleanAddress, ' ،,');

        Log::info('[SANITIZE] Clean address: ' . $cleanAddress);
        Log::info('[SANITIZE] Total removed tokens: ' . count($removedTokens));
        Log::info('=== LAYER 1: SANITIZATION END ===');

        return [
            'clean_address' => $cleanAddress,
            'removed_tokens' => array_values(array_unique($removedTokens)),
            'original_address' => $address
        ];
    }

    /**
     * Normalize Arabic characters
     */
    private function normalizeArabic(string $text): string
    {
        return strtr($text, $this->arabicNormalization);
    }

    /**
     * Lowercase only English characters
     */
    private function lowercaseEnglish(string $text): string
    {
        return preg_replace_callback('/[A-Z]+/', function ($matches) {
            return strtolower($matches[0]);
        }, $text);
    }
}
